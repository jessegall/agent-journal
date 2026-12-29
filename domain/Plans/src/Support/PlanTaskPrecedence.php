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
    public function groupsOf(string $actorId, array $openTaskIds): array
    {
        $plans = Plan::query()
            ->holdingTask(...$openTaskIds)
            ->withStatuses(PlanStatus::Started)
            ->latest('updated_at')
            ->withTasksInOrder()
            ->limit(QueryLimit::MOST_RECORDS)
            ->get();

        // Which plan is in focus only matters once there is another one.
        if ($plans->count() > 1) {
            $plans = $this->focusedFirst($plans, $actorId);
        }

        return $plans->map(self::groupOf(...))->values()->all();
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
