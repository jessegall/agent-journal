<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

/**
 * A log line was written on a task.
 */
final readonly class TaskLogCreated implements TaskEvent
{
    public function __construct(public string $taskId, public string $actorId, public string $logId) {}
}
