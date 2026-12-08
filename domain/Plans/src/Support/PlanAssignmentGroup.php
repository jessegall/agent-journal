<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Assignments\AssignmentGroup;
use App\Assignments\Exceptions\AssignmentGroupTooLarge;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Data\RecordIdentity;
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
 * Collects the records a plan or phase cascade covers, under the plan's structure lock: a plan with its phases and
 * their tasks, or a phase with its tasks. It only reads the database, so it can run again when the transaction does;
 * a task id in a phase that no longer exists aborts the cascade.
 */
final readonly class PlanAssignmentGroup
{
    public function for(RecordIdentity $root): AssignmentGroup
    {
        return match ($root->type) {
            Plan::linkType() => $this->forPlan($root),
            Phase::linkType() => $this->forPhase($root),
            default => throw RecordUnavailable::for($root),
        };
    }

    private function forPlan(RecordIdentity $root): AssignmentGroup
    {
        $plan = PlanResolver::one($root->id)->locked()->resolve();
        $phases = $plan->phases;

        self::assertWithinLimit(1 + $phases->count() + $plan->total_tasks);

        return AssignmentGroup::of($root, [
            ...[...$phases->map(fn (Phase $phase) => $phase->assignmentIdentity())],
            ...self::taskRecords($this->taskIdsOf($phases)),
        ]);
    }

    private function forPhase(RecordIdentity $root): AssignmentGroup
    {
        $unlocked = PhaseResolver::option($root->id)->resolve()->getOrThrow(RecordUnavailable::for($root));
        $plan = PlanResolver::one($unlocked->plan_id)->locked()->resolve();
        $locked = Option::fromValue($plan->phases->find($unlocked->id));
        $phase = $locked->getOrThrow(RecordUnavailable::for($root))->load('phaseTasks');
        self::assertWithinLimit(1 + $phase->total_tasks);

        $taskRecords = self::taskRecords($phase->taskIds());

        return AssignmentGroup::of($root, $taskRecords);
    }

    /**
     * The tasks of these ids as records; a task of no record is refused.
     *
     * @param  list<string>  $ids
     * @return list<RecordIdentity>
     */
    private static function taskRecords(array $ids): array
    {
        $taskIds = array_values(array_unique($ids));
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
    private function taskIdsOf(Collection $phases): array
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
    private static function assertWithinLimit(int $records): void
    {
        if ($records > AssignmentGroup::LARGEST) {
            throw AssignmentGroupTooLarge::for($records);
        }
    }
}
