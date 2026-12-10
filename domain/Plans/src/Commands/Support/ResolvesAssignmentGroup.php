<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\Support;

use App\Assignments\AssignmentGroup;
use App\Assignments\Exceptions\AssignmentGroupTooLarge;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Data\RecordIdentity;
use App\Support\IdList;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * Reads the records a plan or phase cascade covers, under the plan's structure lock: a plan with its phases and their
 * tasks, or a phase with its tasks, for a handler that assigns them. A task id in a phase that no longer exists aborts
 * the cascade.
 *
 * @deprecated
 */
trait ResolvesAssignmentGroup
{
    private function assignmentGroupOf(RecordIdentity $root): AssignmentGroup
    {
        return match ($root->type) {
            Plan::linkType() => $this->planGroupOf($root),
            Phase::linkType() => $this->phaseGroupOf($root),
            default => throw RecordUnavailable::for($root),
        };
    }

    private function planGroupOf(RecordIdentity $root): AssignmentGroup
    {
        $plan = PlanResolver::one($root->id)->locked()->resolve();
        $phases = $plan->phases;

        $this->assertGroupWithinLimit(1 + $phases->count() + $plan->total_tasks);

        return AssignmentGroup::of($root, [
            ...[...$phases->map(fn (Phase $phase) => $phase->assignmentIdentity())],
            ...$this->taskRecordsOf($this->phaseTaskIdsOf($phases)),
        ]);
    }

    private function phaseGroupOf(RecordIdentity $root): AssignmentGroup
    {
        $unlocked = PhaseResolver::option($root->id)->resolve()->getOrThrow(RecordUnavailable::for($root));
        $plan = PlanResolver::one($unlocked->plan_id)->locked()->resolve();
        $locked = Option::fromValue($plan->phases->find($unlocked->id));
        $phase = $locked->getOrThrow(RecordUnavailable::for($root))->load('phaseTasks');
        $this->assertGroupWithinLimit(1 + $phase->total_tasks);

        $taskRecords = $this->taskRecordsOf($phase->taskIds());

        return AssignmentGroup::of($root, $taskRecords);
    }

    /**
     * The tasks of these ids as records; a task of no record is refused.
     *
     * @param  string|list<string>  ...$ids
     * @return list<RecordIdentity>
     */
    private function taskRecordsOf(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $taskIds = array_values(array_unique($flatIds));
        $tasks = TaskResolver::collection($taskIds)->resolve();

        $records = [];

        foreach ($tasks as $task) {
            $records[] = Task::identityOf($task->id);
        }

        return $records;
    }

    /**
     * @param  Collection<int, Phase>  $phases
     * @return list<string>
     */
    private function phaseTaskIdsOf(Collection $phases): array
    {
        $taskIds = EloquentCollection::make($phases->all())->load('phaseTasks')->flatMap(static fn (Phase $phase) => $phase->taskIds());

        return array_values($taskIds->all());
    }

    /**
     * Refuses a unit larger than the one limit before any of its records is read: the count comes from the plan's and
     * phases' task tallies and one count of the plan's phases.
     *
     * @throws AssignmentGroupTooLarge
     */
    private function assertGroupWithinLimit(int $records): void
    {
        if ($records > AssignmentGroup::LARGEST) {
            throw AssignmentGroupTooLarge::for($records);
        }
    }
}
