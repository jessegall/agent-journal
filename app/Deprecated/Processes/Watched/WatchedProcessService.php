<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Watched;

use App\Deprecated\Bus\JournalCommandDispatcher;
use App\Engine\Docker\Contracts\DockerService as Docker;
use App\Engine\Docker\Dtos\ExecStart;
use App\Engine\Docker\Dtos\ExecState;
use App\Engine\Docker\Exceptions\ExecStreamFailed;
use App\Deprecated\Drivers\AgentContainerService;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Processes\Commands\ClaimWatchedRun\ClaimWatchedRunCommand;
use App\Deprecated\Processes\Commands\RecordWatchedExec\RecordWatchedExecCommand;
use App\Deprecated\Processes\Commands\RecordWatchedProcessGroup\RecordWatchedProcessGroupCommand;
use App\Deprecated\Processes\Data\PlanStep;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Exceptions\WatchedStartFailed;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Support\Docker\Dtos\ExecFrame;
use App\Deprecated\Processes\Support\Docker\ExecFrameCollector;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use Illuminate\Process\Factory as ProcessFactory;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;

use function Illuminate\Support\artisan_binary;
use function Illuminate\Support\php_binary;
use App\Deprecated\Processes\Watched\WatchedRunReport;
use App\Deprecated\Processes\Watched\WatchedStop;
use App\Deprecated\Processes\Watched\WatchedHandshake;

/**
 * Runs the commands agents start with start_process: each run's supervisor starts as a process of its own once the
 * run is kept, claims the run once, runs its one command as an exec in the agent's container and reports what it
 * prints and how it ends, as a host reports a host run.
 *
 * @deprecated
 */
final readonly class WatchedProcessService
{
    /**
     * The most bytes one read of the command's output takes.
     */
    private const int READ_BYTE_LIMIT = 65536;

    /**
     * How often the supervisor reports to the journal that it still watches, well inside the time after which a run
     * is lost.
     */
    private const int HEARTBEAT_SECONDS = 2;

    /**
     * How often, and how far apart, Docker is asked for the exit code of a command whose output ended.
     */
    private const int EXIT_LOOK_LIMIT = 20;

    private const int EXIT_LOOK_MILLISECONDS = 250;

    public function __construct(
        private Docker $docker,
        private JournalCommandDispatcher $commands,
        private ProcessFactory $processes,
        private AgentContainerService $containers,
        private DriverService $drivers,
    ) {}

    /**
     * Starts the run's supervisor as a process of its own that outlives the request, so the command runs as long as
     * it takes; the supervisor writes what goes wrong to the container's log.
     */
    public function startSupervisor(string $runId): void
    {
        $words = [
            php_binary(),
            base_path(artisan_binary()),
            'process:supervise',
            $runId,
        ];

        $quotedWords = array_map(escapeshellarg(...), $words);
        $supervisor = implode(' ', $quotedWords);

        $this->processes->newPendingProcess()
            ->run("setsid {$supervisor} </dev/null >>/proc/1/fd/2 2>&1 &")
            ->throw();
    }

    /**
     * Claims the run under a key of its own, so a second supervisor of the same run finds it taken and leaves it, and a
     * run stopped or made stale before its claim is left too; then runs and reports its command to its end.
     */
    public function supervise(string $runId): void
    {
        $claim = new ClaimWatchedRunCommand($runId, (string) Str::ulid());
        $eventKey = $this->commands->run(WatchedRunReport::ENTRY, $claim);

        if ($eventKey->isEmpty()) {
            return;
        }

        $run = ProcessRunResolver::one($runId)->acrossActors()->acrossProjects()->resolve();

        $this->superviseClaimedRun($run);
    }

    /**
     * The work container of the session that started the run, started when it has none, so the command outlives the
     * agent's turn.
     */
    private function workContainerIdOf(ProcessRun $run): string
    {
        $session = AgentSessionResolver::one($run->watchingSessionId())->resolve();
        $driver = $this->drivers->containerDriver($session->driver_key);

        return $this->containers->workContainerOf($driver, $session)->id;
    }

    /**
     * Reads the command's output to its end, passing each frame on, and every two seconds reports that it still
     * watches and moves a stop on; answers whether the output ended on a whole frame.
     *
     * @throws WatchedStartFailed
     * @throws ExecStreamFailed
     */
    private function follow(
        ProcessRun $run,
        string $containerId,
        string $execId,
        WatchedRunReport $report,
        WatchedStop $stop,
    ): bool {
        $output = $this->docker->streamExec($execId);
        $frames = new ExecFrameCollector();
        $handshake = new WatchedHandshake();
        $lastHeartbeat = hrtime(true);

        while (! $output->hasEnded()) {
            foreach ($frames->add($output->read(self::READ_BYTE_LIMIT)) as $frame) {
                $this->pass($frame, $handshake, $run, $report, $containerId);
            }

            if ($this->needsHeartbeat($lastHeartbeat)) {
                $report->heartbeat();
                $stop->advance();
                $lastHeartbeat = hrtime(true);
            }
        }

        $handshake->assertRead();

        return ! $frames->hasPartialFrame();
    }

    /**
     * @throws WatchedStartFailed
     */
    private function pass(
        ExecFrame $frame,
        WatchedHandshake $handshake,
        ProcessRun $run,
        WatchedRunReport $report,
        string $host,
    ): void {
        if ($frame->isStandardError()) {
            $report->output(OutputStream::Stderr, $frame->bytes);

            return;
        }

        $bytes = $handshake->read($frame->bytes, fn (int $group) => $this->recordStart($group, $run, $report, $host));

        if ($this->hasBytes($bytes)) {
            $report->output(OutputStream::Stdout, $bytes);
        }
    }

    /**
     * The exec as Docker reports it once its output ended; it may show the exec running for a moment after that.
     */
    private function endOf(string $execId): ExecState
    {
        $state = $this->docker->execState($execId);

        for ($look = 1; $look < self::EXIT_LOOK_LIMIT && $state->isRunning; $look++) {
            Sleep::for(self::EXIT_LOOK_MILLISECONDS)->milliseconds();
            $state = $this->docker->execState($execId);
        }

        return $state;
    }

    /**
     * The command started at the head of its process group, inside the host container.
     */
    private function recordStart(int $group, ProcessRun $run, WatchedRunReport $report, string $host): void
    {
        $this->commands->run(WatchedRunReport::ENTRY, new RecordWatchedProcessGroupCommand($run->id, $group));
        $report->started($host);
    }

    private function queueReport(ProcessRun $run, PlanStep $command): WatchedRunReport
    {
        $segment = new SegmentKey($command->node, 1, $command->operation);
        $report = new WatchedRunReport($this->commands, $run->id, $segment);
        $report->queued();

        return $report;
    }

    private function watchExec(ProcessRun $run, PlanStep $command, WatchedRunReport $report): void
    {
        $containerId = $this->workContainerIdOf($run);
        $execId = $this->docker->createExec($containerId, ExecStart::watched($command->literalArguments()));
        $exec = new RecordWatchedExecCommand($run->id, $containerId, $execId);
        $this->commands->run(WatchedRunReport::ENTRY, $exec);

        try {
            $stop = new WatchedStop($this->docker, $run, $containerId, $execId);
            $isDrained = $this->follow($run, $containerId, $execId, $report, $stop);
        } catch (WatchedStartFailed|ExecStreamFailed $failure) {
            $report->failedToStart($failure->getMessage());

            return;
        }

        $report->ended($this->endOf($execId), $isDrained);
    }

    private function superviseClaimedRun(ProcessRun $run): void
    {
        $command = $run->plan->watchedCommand();
        $report = $this->queueReport($run, $command);

        if ($run->refresh()->isStopRequested()) {
            $report->stoppedBeforeStart((string) $run->stop_reason);

            return;
        }

        $this->watchExec($run, $command, $report);
    }

    /** @phpstan-assert-if-true !'' $bytes */
    private function hasBytes(mixed $bytes): bool
    {
        return $bytes !== '';
    }

    private function needsHeartbeat(mixed $lastHeartbeat): bool
    {
        return hrtime(true) - $lastHeartbeat >= self::HEARTBEAT_SECONDS * 1_000_000_000;
    }
}
