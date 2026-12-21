<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Engine\Options\Option;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\Tasks\Contracts\TaskStartGuard;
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
            ->map(static fn (Plan $plan): string => __('plans.refused.not_approved', ['number' => $plan->number]));
    }
}
