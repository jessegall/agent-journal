<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Waits;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\CheckRunner;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Enums\CheckStatus;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Domain\Projects\Models\Project;
use Domain\Tasks\Contracts\TaskCheck;
use Domain\Tasks\Dto\TaskCheckOutcome;
use Domain\Tasks\Exceptions\TaskRefused;
use Generator;
use Override;

/**
 * Runs the command a blocked task waits on, as whoever asked for it may run it.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class TaskChecks implements TaskCheck
{
    public function __construct(private Journal $journal, private AgentsApi $agents) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function assertCanRun(Actor $actor, Option $projectId = new None()): void
    {
        if (! $this->allowedRunnersOf($actor, $projectId)->valid()) {
            throw TaskRefused::noCheckFolder();
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function run(Actor $actor, string $command, Option $projectId = new None()): TaskCheckOutcome
    {
        foreach ($this->allowedRunnersOf($actor, $projectId) as $target => $runner) {
            return self::outcomeOf($runner->run($actor, $target, $command));
        }

        return new TaskCheckOutcome(false, new Some(__('tasks.refused.no_check_folder')));
    }

    /**
     * Each place the actor may run a command in, with what runs it there, the first choice first.
     *
     * @param  Actor  $actor
     * @param  Option<string>  $projectId
     * @return Generator<RecordReference, CheckRunner>
     */
    private function allowedRunnersOf(Actor $actor, Option $projectId = new None()): Generator
    {
        foreach ($this->targetsOf($actor, $projectId) as $target) {
            foreach ($this->runners() as $runner) {
                if ($runner->serves($target) && $runner->allows($actor, $target)) {
                    yield $target => $runner;
                }
            }
        }
    }

    /**
     * The outcome of a run, with why when the command could not run.
     */
    private static function outcomeOf(CheckResultData $result): TaskCheckOutcome
    {
        $problem = Option::when($result->status === CheckStatus::CouldNotRun, $result->ending());

        return new TaskCheckOutcome($result->status === CheckStatus::Passing, $problem);
    }

    /**
     * Where the command may run: in the project of the task, or else as the agent that asked for it.
     *
     * @param  Actor  $actor
     * @param  Option<string>  $projectId
     * @return list<RecordReference>
     */
    private function targetsOf(Actor $actor, Option $projectId = new None()): array
    {
        $targets = [];

        foreach ($projectId as $id) {
            $targets[] = RecordReference::to(Project::class, $id);
        }

        foreach ($this->agents->findMany(AgentFilters::forActors($actor->actorId())) as $agent) {
            $targets[] = RecordReference::to(Agent::class, $agent->id);
        }

        return $targets;
    }

    /**
     * What runs check commands; none while Automation is off.
     *
     * @return list<CheckRunner>
     */
    private function runners(): array
    {
        return $this->journal->extensions()->implementing(CheckRunner::class)->make();
    }
}
