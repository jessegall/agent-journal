<?php

declare(strict_types=1);

namespace App\Processes\Watched;

use App\Bus\JournalCommandDispatcher;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ExecStart;
use App\Docker\Dtos\ExecState;
use App\Docker\Exceptions\ExecStreamFailed;
use App\Drivers\AgentContainerService;
use App\Drivers\DriverService;
use App\Drivers\Routines\Data\SessionInput;
use App\Drivers\Routines\SessionWorkHost;
use App\Processes\Data\PlanStep;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Enums\OutputStream;
use App\Processes\Exceptions\WatchedStartFailed;
use App\Processes\Models\ProcessRun;
use App\Processes\Support\Docker\Dtos\ExecFrame;
use App\Processes\Support\Docker\ExecFrameCollector;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Processes\ProcessRunResolver;
use App\States\StackTransaction;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Container\Attributes\Config;
use Illuminate\Process\Factory as ProcessFactory;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;

use function Illuminate\Support\artisan_binary;
use function Illuminate\Support\php_binary;

/**
 * Runs the commands agents start with start_process: each run's supervisor starts as a process of its own once the
 * run is kept, claims the run once, runs its one command as an exec in the agent's container and reports what it
 * prints and how it ends, as a host reports a host run.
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

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProcessRunResolver $run,

        #[Resolver]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private DockerApi $docker,
        private JournalCommandDispatcher $commands,
        private ProcessFactory $processes,
        private StackTransaction $transaction,
        private AgentContainerService $containers,
        private SessionWorkHost $work,
        private DriverService $drivers,
        #[Config('app.key')]
        private string $appKey,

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
        $claim = $this->transaction->run(fn () => $this->claim($runId));

        if ($claim === null) {
            return;
        }

        $run = $this->run->forAnyoneWithId($runId)->one()->resolve();

        $command = $run->plan->watchedCommand();
        $report = $this->queueReport($run, $command);

        if ($run->refresh()->isStopRequested()) {
            $report->stoppedBeforeStart($run);

            return;
        }

        $this->watchExec($run, $command, $report);
    }

    /**
     * The work container of the session that started the run, started when it has none, so the command outlives the
     * agent's turn.
     */
    private function workContainerIdOf(ProcessRun $run, WatchedRunReport $report): string|null
    {
        $sessionId = $run->watchingSessionId();

        if ($this->work->isEnabled()) {
            return $this->awaitWorkContainer($run, $report, $sessionId);
        }

        $session = $this->session->one($sessionId)->resolve();
        $driver = $this->drivers->containerDriver($session->driver_key);

        return $this->containers->workContainerOf($driver, $session)->id;
    }

    private function awaitWorkContainer(ProcessRun $run, WatchedRunReport $report, string $sessionId): string|null
    {
        $input = SessionInput::from(['sessionId' => $sessionId]);

        while (! $run->refresh()->isStopRequested()) {
            $id = $this->work->request($input);

            if ($id !== null) {
                return $id;
            }

            $report->heartbeat();
            sleep(self::HEARTBEAT_SECONDS);
        }

        return null;
    }

    /**
     * The event key of the run claimed under the row's lock, or none when another supervisor holds it or the run was
     * stopped or made stale before it could start.
     */
    private function claim(string $runId): string|null
    {
        $run = $this->run->lockedForAnyActor($runId)->resolve();

        if ($run->isStale()) {
            return null;
        }

        return $run->consumeFor((string) Str::ulid(), $this->appKey);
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
        $output = $this->docker->attachExec($execId);
        $frames = new ExecFrameCollector();
        $handshake = new WatchedHandshake();
        $lastHeartbeat = hrtime(true);

        while (! $output->hasEnded()) {
            foreach ($frames->add($output->read(self::READ_BYTE_LIMIT)) as $frame) {
                $this->pass($frame, $handshake, $run, $report, $containerId);
            }

            if (hrtime(true) - $lastHeartbeat >= self::HEARTBEAT_SECONDS * 1_000_000_000) {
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

        if ($bytes !== '') {
            $report->output(OutputStream::Stdout, $bytes);
        }
    }

    /**
     * The exec as Docker reports it once its output ended; it may show the exec running for a moment after that.
     */
    private function endOf(string $execId): ExecState
    {
        $state = $this->docker->inspectExec($execId);

        for ($look = 1; $look < self::EXIT_LOOK_LIMIT && $state->isRunning; $look++) {
            Sleep::for(self::EXIT_LOOK_MILLISECONDS)->milliseconds();
            $state = $this->docker->inspectExec($execId);
        }

        return $state;
    }

    /**
     * The command started at the head of its process group, inside the host container.
     */
    private function recordStart(int $group, ProcessRun $run, WatchedRunReport $report, string $host): void
    {
        $this->transaction->run(fn () => $run->recordProcessGroup($group));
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
        try {
            $containerId = $this->workContainerIdOf($run, $report);
        } catch (RoutineActionFailed $failure) {
            $report->failedToStart($failure->getMessage());

            return;
        }

        if ($containerId === null || $run->refresh()->isStopRequested()) {
            $report->stoppedBeforeStart($run);

            return;
        }

        $execId = $this->docker->createExec($containerId, ExecStart::watched($command->literalArguments()));
        $this->transaction->run(fn () => $run->recordExec($containerId, $execId));

        try {
            $stop = new WatchedStop($this->docker, $run, $containerId, $execId);
            $isDrained = $this->follow($run, $containerId, $execId, $report, $stop);
        } catch (WatchedStartFailed|ExecStreamFailed $failure) {
            $report->failedToStart($failure->getMessage());

            return;
        }

        $report->ended($this->endOf($execId), $isDrained);
    }
}
