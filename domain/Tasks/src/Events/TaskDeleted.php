<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

/**
 * A task was deleted with its log.
 */
final readonly class TaskDeleted implements TaskEvent
{
    public function __construct(public string $taskId, public int $number) {}
}
