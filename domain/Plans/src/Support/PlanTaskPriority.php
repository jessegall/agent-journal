<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Engine\Domains\QueryLimit;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Contracts\TaskPrioritySource;
use Domain\Tasks\Dto\DecidedPriority;
use Domain\Tasks\Enums\TaskPriority;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

/**
 * Gives each task in a plan that has not ended the normal priority, as the order of the plan counts there.
 */
final readonly class PlanTaskPriority implements TaskPrioritySource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function prioritiesOf(array $taskIds): array
    {
        $plans = Plan::query()
            ->holdingTask(...$taskIds)
            ->withStatuses(PlanStatus::Draft, PlanStatus::AwaitingApproval, PlanStatus::Approved, PlanStatus::Started)
            ->with(['phaseTasks' => static fn (HasMany $tasks): HasMany => $tasks->whereIn('task_id', $taskIds)])
            ->limit(QueryLimit::MOST_RECORDS)
            ->get();

        $decided = [];

        foreach ($plans as $plan) {
            $priority = self::priorityOf($plan);

            $decided += array_fill_keys(array_intersect($taskIds, $plan->taskIds()), $priority);
        }

        return $decided;
    }

    /**
     * The priority of a task of the plan, linked to the plan.
     */
    private static function priorityOf(Plan $plan): DecidedPriority
    {
        return new DecidedPriority(
            TaskPriority::Normal->value,
            __('plans.task_priority.line'),
            __('plans.task_priority.decider', ['number' => $plan->number]),
            $plan->address(),
        );
    }
}
