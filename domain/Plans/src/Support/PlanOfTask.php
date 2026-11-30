<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use Domain\Plans\Models\Phase;
use Domain\Tasks\Contracts\TaskPlanLabel;

/**
 * The plan a task belongs to, read from the phase that holds it, labelled as the task's reader names it.
 */
final readonly class PlanOfTask implements TaskPlanLabel
{
    public function labelOf(string $taskId): string|null
    {
        $phase = Phase::query()->holdingTask($taskId)->withPlan()->first();

        if ($phase === null) {
            return null;
        }

        return "plan {$phase->plan->number}";
    }
}
