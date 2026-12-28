<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

/**
 * A task was created.
 */
final readonly class TaskCreated implements TaskRecordEvent
{
    public function __construct(public string $taskId, public int $number) {}
}
