<?php

declare(strict_types=1);

namespace Domain\Tasks\Policies;

use App\Access\Contracts\Policy;
use Domain\Tasks\Models\TaskStartWait;

/**
 * Who may review or drop a wait to start a task: only the agent the wait belongs to sees it at all.
 */
final readonly class TaskStartWaitPolicy implements Policy
{
    public static function model(): string
    {
        return TaskStartWait::class;
    }
}
