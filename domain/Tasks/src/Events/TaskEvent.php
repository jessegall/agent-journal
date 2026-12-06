<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\States\Contracts\Events\Event;
use Domain\Tasks\TaskEntity;

/**
 * A fact about tasks and their runs: every event of that subject implements it, so a listener typed on it receives them all.
 */
interface TaskEvent extends Event, TaskEntity
{
    public string $taskId { get; }
}
