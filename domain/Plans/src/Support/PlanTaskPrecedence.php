<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\QueryLimit;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\PhaseTask;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Contracts\TaskPrecedence;
use Domain\Tasks\Dto\TaskGroup;
use Illuminate\Database\Eloquent\Collection;
use Override;

/**
 * Puts the tasks of started plans before an agent's other tasks, those of the plan it works on first.
 */
final readonly class PlanTaskPrecedence implements TaskPrecedence
{
    public function __construct(
        private WorkedPlanReader $worked,
        private ActorResolver $actors,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function groupsOfEach(array $openTaskIds): array
    {
        $allIds = array_values(array_unique(array_merge([], ...array_values($openTaskIds))));

        if ($allIds === []) {
            return [];
        }

        $plans = Plan::query()
            ->holdingTask(...$allIds)
            ->withStatuses(PlanStatus::Started)
            ->latest('updated_at')
            ->withTasksInOrder()
            ->limit(QueryLimit::RECORD_LIMIT)
            ->get();

        $groups = [];

        foreach ($openTaskIds as $actorId => $taskIds) {
            $groups[$actorId] = $this->groupsFor($plans, $actorId, $taskIds);
        }

        return $groups;
    }

    /**
     * The groups of one actor, out of the started plans of all of them.
     *
     * @param  Collection<int, Plan>  $plans
     * @param  string  $actorId
     * @param  list<string>  $openTaskIds
     * @return list<TaskGroup>
     */
    private function groupsFor(Collection $plans, string $actorId, array $openTaskIds): array
    {
        $own = $plans->filter(static fn (Plan $plan): bool => self::holdsAny($plan, $openTaskIds))->values();

        // Which plan is in focus only matters once there is another one.
        if ($own->count() > 1) {
            $own = $this->focusedFirst($own, $actorId);
        }

        return $own->map(self::groupOf(...))->values()->all();
    }

    /**
     * Whether the plan holds one of the tasks.
     *
     * @param  Plan  $plan
     * @param  list<string>  $taskIds
     * @return bool
     */
    private static function holdsAny(Plan $plan, array $taskIds): bool
    {
        return array_intersect(self::groupOf($plan)->taskIds, $taskIds) !== [];
    }

    /**
     * The plans with the one the agent works on at the front.
     *
     * @param  Collection<int, Plan>  $plans
     * @param  string  $actorId
     * @return Collection<int, Plan>
     */
    private function focusedFirst(Collection $plans, string $actorId): Collection
    {
        foreach ($this->worked->planOf($this->actors->actorOf($actorId)) as $focused) {
            return $plans->sortByDesc(static fn (Plan $plan): bool => $plan->id === $focused->id)->values();
        }

        return $plans;
    }

    /**
     * The tasks of the plan, phase by phase.
     */
    private static function groupOf(Plan $plan): TaskGroup
    {
        $taskIds = $plan->phases
            ->flatMap(static fn (Phase $phase): Collection => $phase->phaseTasksInOrder)
            ->map(static fn (PhaseTask $place): string => $place->task_id)
            ->values()
            ->all();

        return new TaskGroup(__('plans.task_priority.decider', ['number' => $plan->number]), $taskIds);
    }
}
