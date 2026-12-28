<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Contracts\TaskStartGuard;
use Domain\Tasks\Dto\TaskHold;
use Override;

/**
 * Holds the tasks of a plan back until a user approved it.
 */
final readonly class PlanTaskGuard implements TaskStartGuard
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function holdOf(string $taskId): Option
    {
        return Plan::query()
            ->holdingTask($taskId)
            ->withStatuses(PlanStatus::Draft, PlanStatus::AwaitingApproval)
            ->option()
            ->map(static fn (Plan $plan): TaskHold => new TaskHold(
                __('plans.refused.not_approved', ['number' => $plan->number]),
                new Some(__('plans.prompts.refused.not_approved')),
            ));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heldIds(array $taskIds): array
    {
        $plans = Plan::query()
            ->holdingTask(...$taskIds)
            ->withStatuses(PlanStatus::Draft, PlanStatus::AwaitingApproval)
            ->with('phaseTasks')
            ->get();

        $inPlans = $plans->flatMap(static fn (Plan $plan): array => $plan->taskIds())->all();

        return array_values(array_intersect($taskIds, $inPlans));
    }
}
