<?php

declare(strict_types=1);

namespace Domain\Tasks\Contracts;

use App\States\Contracts\Events\Event;
use Domain\Tasks\TaskEntity;

/**
 * A change to what a task waits on.
 */
interface TaskWaitEvent extends Event, TaskEntity
{
    public string $taskId { get; }
}
