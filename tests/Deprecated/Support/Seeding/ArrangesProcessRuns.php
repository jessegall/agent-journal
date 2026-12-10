<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Seeding;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Command;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Processes\Commands\MarkSegmentRunCapture\MarkSegmentRunCaptureCommand;
use App\Deprecated\Processes\Commands\RecordProcessRun\RecordProcessRunCommand;
use App\Deprecated\Processes\Commands\RecordRunChunk\RecordRunChunkCommand;
use App\Deprecated\Processes\Commands\RecordRunEvents\RecordRunEventsCommand;
use App\Deprecated\Processes\Dtos\RunEventBatch;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Enums\RunEventType;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Processes\Events\ProcessRunConsumed;
use App\Deprecated\Processes\Events\ProcessRunSpawned;
use App\Deprecated\Processes\ManifestValidator;
use App\Deprecated\Processes\Models\ProcessOutput;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Processes\Watched\WatchedProcessService;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use Carbon\CarbonImmutable;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Process;
use PhpOption\Option;
use Tests\Deprecated\Support\Seeding\Exceptions\FixtureRefused;
use Tests\Deprecated\Support\Seeding\NoProject;

/**
 * Process runs kept under the names a test gives them: a shell line admitted for the actor in place in the project
 * folder, consumed by the runner, and its segments started on a host; they are not task runs.
 */
trait ArrangesProcessRuns
{
    /**
     * The host every arranged segment runs on.
     */
    public const string PROCESS_HOST = 'test host';

    /**
     * @var array<string, string> each run's id by its name
     */
    private array $processRunIds = [];

    /**
     * An agent with no project, started in a container, whose runs work in its scratch folder; the runner is on.
     */
    public function scratchStart(string $name): self
    {
        config(['journal.processes.runner' => true]);
        $start = $this->signedStart($name, null, new NoProject());
        $start->startRequest($this->app);

        return $this;
    }

    /**
     * Admits the line for the acting agent under a request key of the run's name, and the runner takes the run.
     */
    public function processRun(string $name, string $line): self
    {
        $this->admittedProcessRun($name, $line);
        $this->processRunCalled($name)->consumeFor("consume-{$name}", (string) config('app.key'));

        return $this;
    }

    /**
     * Admits the line for the acting agent under a request key of the run's name; no runner has taken it yet.
     */
    public function admittedProcessRun(string $name, string $line): self
    {
        if (array_key_exists($name, $this->processRunIds)) {
            throw FixtureRefused::occupiedAlias($name, ProcessRun::class);
        }

        config(['journal.processes.runner' => true]);
        $command = new RecordProcessRunCommand(ShellDialect::Bash, $line, base_path(), "process-{$name}", projectSelectionKey: $this->actingSelectionKey());
        $recorded = $this->run($command)->get();
        $this->processRunIds[$name] = $recorded->outcome->runId;

        return $this;
    }

    /**
     * The run the verb admits and no runner has taken yet, given back at once.
     */
    public function createAdmittedProcessRun(string $name, string $line): ProcessRun
    {
        return $this->admittedProcessRun($name, $line)->processRunCalled($name);
    }

    /**
     * Output the segment wrote on a stream, recorded as its runner ships it, starting at the offset.
     */
    public function segmentOutput(SegmentRun $segment, OutputStream $stream, string $bytes, int $offset = 0): self
    {
        $command = new RecordRunChunkCommand(
            $segment->process_run_id,
            $stream,
            $segment->syntax_node,
            $segment->attempt,
            $segment->operation,
            $offset,
            base64_encode($bytes),
        );

        $this->asRunRequester($segment, $command);

        return $this;
    }

    /**
     * The segment's capture marked from what its stored chunks hold, as the end of its run marks it.
     */
    public function segmentCaptureMarked(SegmentRun $segment): self
    {
        $resource = $segment->refresh()->load('chunks')->asResource();
        $state = $this->app->make(ManifestValidator::class)->stateOf($resource, $resource->chunks);

        $this->asRunRequester($segment, new MarkSegmentRunCaptureCommand($segment->process_run_id, $segment->id, $state));

        return $this;
    }

    /**
     * Runs the command as the agent or user that asked for the segment's run, as its runner reports for it.
     *
     * @param  Command<mixed>  $command
     */
    private function asRunRequester(SegmentRun $segment, Command $command): void
    {
        $requester = $segment->run->author();

        $this->requests->during(fn () => $this->actAsRequester($requester), fn () => $this->run($command));
    }

    private function actAsRequester(ActorReference $requester): void
    {
        if ($requester->isUser()) {
            $this->requests->asUserId($requester->id);

            return;
        }

        $this->requests->asAgentId($requester->id);
    }

    /**
     * A segment of the run started on the test host.
     */
    public function runningSegment(string $name, SegmentKey $segment): self
    {
        $this->processRunCalled($name)->createSegmentRun($segment)->start(self::PROCESS_HOST, 1);

        return $this;
    }

    /**
     * The run went on past its agent's wait and took the next output number.
     */
    public function outputNumbered(string $name): self
    {
        $this->processRunCalled($name)->createProcessOutput()->moveOn(10);

        return $this;
    }

    /**
     * The named run spawned and still lives past a quick command's wait: the wait goes by and the runner sends its
     * heartbeat.
     */
    public function outlastedRun(string $name): self
    {
        $run = $this->processRunCalled($name);
        $run->recordSpawn();
        $later = CarbonImmutable::now()->addSeconds(11);
        $this->travelTo($later);

        return $this->heartbeatOfRun($name);
    }

    /**
     * The runner sends a heartbeat of the named run, as it does while the run lives.
     */
    public function heartbeatOfRun(string $name): self
    {
        $heartbeat = RunEventBatch::from(['events' => [['sequence' => 1, 'type' => RunEventType::Heartbeat->value]]]);
        $runId = $this->processRunCalled($name)->id;
        $this->app->make(CommandBus::class)->run(new RecordRunEventsCommand($runId, $heartbeat));

        return $this;
    }

    /**
     * The run the naming verb admits and the runner takes, given back at once instead of read back by its name.
     */
    public function createProcessRun(string $name, string $line): ProcessRun
    {
        return $this->processRun($name, $line)->processRunCalled($name);
    }

    public function processRunCalled(string $name): ProcessRun
    {
        $id = $this->processRunIds[$name] ?? throw FixtureRefused::missingAlias('process run', $name, self::OWNER);

        return ProcessRunResolver::one($id)->acrossActors()->acrossProjects()->resolve();
    }

    /**
     * The newest attempt of the run's segment at this syntax node.
     */
    public function segmentOf(string $name, int $node): SegmentRun
    {
        $run = $this->processRunCalled($name);

        return $run->load('segments')->segments->where('syntax_node', $node)->sortByDesc('attempt')->firstOrFail();
    }

    /**
     * Runs agents start with start_process are kept and their supervisor's start is recorded, but no supervisor starts on its own:
     * the test runs it in place with superviseOutput.
     */
    public function holdSupervisorStarts(): self
    {
        Process::fake();

        return $this;
    }

    /**
     * The supervisor of the watched run behind the numbered output runs here, in the test, to the run's end.
     */
    public function superviseOutput(int $number): self
    {
        $this->app->make(WatchedProcessService::class)->supervise($this->runOfOutput($number)->id);

        return $this;
    }

    /**
     * The start of the watched run behind the numbered output started its supervisor, once.
     */
    public function assertSupervisorStarted(int $number): self
    {
        $runId = $this->runOfOutput($number)->id;
        Process::assertRanTimes(fn (PendingProcess $process) => str_contains((string) $process->command, $runId), 1);

        return $this;
    }

    /**
     * The watched run behind the numbered output is asked to stop at the moment its supervisor claims it or its
     * command starts, as its owner would press Stop then.
     *
     * @param  class-string<ProcessRunConsumed|ProcessRunSpawned>  $moment
     */
    public function stopOutputAt(int $number, string $moment, string $reason): self
    {
        $runId = $this->runOfOutput($number)->id;
        Event::listen($moment, function (ProcessRunConsumed|ProcessRunSpawned $event) use ($runId, $reason): void {
            if ($event->runId === $runId) {
                ProcessRunResolver::one($runId)->acrossActors()->acrossProjects()->resolve()->requestStop($reason);
            }
        });

        return $this;
    }

    public function runOfOutput(int $number): ProcessRun
    {
        $missing = FixtureRefused::missingAlias('numbered output', (string) $number, self::OWNER);
        $output = Option::fromValue(ProcessOutput::query()->numbered($number)->first())->getOrThrow($missing);

        return ProcessRunResolver::one($output->process_run_id)->acrossActors()->acrossProjects()->resolve();
    }
}
