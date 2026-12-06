<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Assignments\AssignmentGroup;
use App\Assignments\Exceptions\AssignmentGroupTooLarge;
use App\Processes\Data\RecoveryCall;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Plans\Resolvers\PhaseTaskResolver;
use Domain\Plans\Resolvers\PlanResolver;
use Domain\Tasks\Contracts\TaskAssignmentRepository;
use Illuminate\Support\Collection;

/**
 * Collects the records a plan or phase cascade covers, under the plan's structure lock: a plan with its phases and
 * their tasks, or a phase with its tasks. It only reads the database, so it can run again when the transaction does;
 * a task id in a phase that no longer exists aborts the cascade.
 */
final readonly class PlanAssignmentGroup
{
    /**
     * @param  PlanResolver<Plan>  $plan
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private PlanResolver $plan,

        #[Resolver]
        private PhaseResolver $phase,

        #[Resolver]
        private PhaseTaskResolver $task,

        // ----------[ Dependencies ]----------

        private TaskAssignmentRepository $tasks,

    ) {}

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
        $plan = $this->plan->one($root->id)->resolve();
        self::assertWithinLimit(1 + $plan->phases()->count() + $plan->total_tasks);

        $phases = $this->phase->forPlanByNumber($plan->id)->many()->resolve();

        return $this->group($root, $plan->id, [
            ...array_values($phases->map(fn (Phase $phase) => $phase->assignmentIdentity())->all()),
            ...$this->tasks->records($this->taskIdsOf($phases)),
        ]);
    }

    private function forPhase(RecordIdentity $root): AssignmentGroup
    {
        $phase = $this->phase->ofId($root->id)->refusing(RecordUnavailable::for($root))->one()->resolve();
        $this->plan->one($phase->plan_id)->resolve();
        self::assertWithinLimit(1 + $phase->total_tasks);

        return $this->group($root, $phase->plan_id, $this->tasks->records($this->taskIdsOf(new Collection([$phase]))));
    }

    /**
     * @param  list<RecordIdentity>  $records
     */
    private function group(RecordIdentity $root, string $planId, array $records): AssignmentGroup
    {
        return new AssignmentGroup($root, $records, new RecoveryCall('plans_read', ['plan_id' => $planId]));
    }

    /**
     * @param  Collection<int, Phase>  $phases
     * @return list<string>
     */
    private function taskIdsOf(Collection $phases): array
    {
        $phaseIds = array_values($phases->map(static fn (Phase $phase) => $phase->id)->all());

        return $this->task->taskIdsForPhases($phaseIds)->resolve();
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
