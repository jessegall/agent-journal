<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

/**
 * A task's title, brief, status or outcome changed.
 */
final readonly class TaskUpdated implements TaskEvent
{
    public function __construct(public string $taskId, public string $status) {}
}
