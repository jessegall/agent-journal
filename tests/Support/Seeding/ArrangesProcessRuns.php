<?php

declare(strict_types=1);

namespace Tests\Support\Seeding;

use App\Access\Contracts\ShellAdmission;
use App\Processes\Data\ExecutionContext;
use App\Processes\Data\PartKey;
use App\Processes\Enums\ShellDialect;
use App\Processes\Events\ProcessRunConsumed;
use App\Processes\Events\ProcessRunSpawned;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessOutput;
use App\Processes\Models\ProcessRun;
use App\Processes\Watched\WatchedProcessService;
use App\Projects\Data\NoProject;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Process;
use Tests\Support\Seeding\Exceptions\FixtureRefused;

/**
 * Process runs kept under the names a test gives them: a shell line admitted for the actor in place in the project
 * folder, consumed by the runner, and its parts started on a host; they are not task runs.
 */
trait ArrangesProcessRuns
{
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
        $start = $this->signedStart($name, project: new NoProject());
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
        $admission = $this->app->make(ShellAdmission::class)
            ->admit($line, ShellDialect::Bash, ExecutionContext::inFolder(base_path()), "process-{$name}");
        $this->processRunIds[$name] = $admission->runId();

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
     * A part of the run started on the test host.
     */
    public function runningPart(string $name, PartKey $part): self
    {
        PartRun::create($this->processRunCalled($name), $part)->start('test host', 1);

        return $this;
    }

    /**
     * The run went on past its agent's wait and took the next output number.
     */
    public function outputNumbered(string $name): self
    {
        ProcessOutput::create($this->processRunCalled($name))->moveOn(10);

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

        return ProcessRun::findForAnyActor($id);
    }

    /**
     * The newest attempt of the run's part at this syntax node.
     */
    public function partOf(string $name, int $node): PartRun
    {
        return PartRun::findLatestAttemptAt($this->processRunCalled($name), $node);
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
                ProcessRun::findForAnyActor($runId)->requestStop($reason);
            }
        });

        return $this;
    }

    public function runOfOutput(int $number): ProcessRun
    {
        $output = ProcessOutput::findByNumber($number) ?? throw FixtureRefused::missingAlias('numbered output', (string) $number, self::OWNER);

        return ProcessRun::findForAnyActor($output->process_run_id);
    }
}
