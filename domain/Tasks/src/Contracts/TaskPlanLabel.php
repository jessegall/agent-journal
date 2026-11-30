<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

/**
 * The short label of the plan a task belongs to, such as plan 12, as the task's reader names it; none when the task is
 * in no plan or no domain keeps plans.
 */
interface TaskPlanLabel
{
    public function labelOf(string $taskId): string|null;
}
