<?php

declare(strict_types=1);

namespace Tests\Support\Seeding;

use App\Access\Contracts\ShellAdmission;
use App\Models\Runs\PartRun;
use App\Models\Runs\ProcessOutput;
use App\Models\Runs\ProcessRun;
use App\Models\Sessions\SessionPolicy;
use App\Processes\Enums\ShellDialect;
use App\Processes\Values\PartKey;
use App\Projects\Values\NoProject;
use App\Sessions\Values\FrozenWorkspace;
use App\Sessions\Values\StartPolicy;
use App\Values\ExecutionContext;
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
        SessionPolicy::create(
            $start->session,
            FrozenWorkspace::ofAgent($start->agent),
            StartPolicy::mainInContainer('scratch-image'),
        );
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
        ProcessOutput::create($this->processRunCalled($name), 10);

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
}
