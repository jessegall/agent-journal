<?php

declare(strict_types=1);

namespace Domain\Tasks\Enums;

/**
 * The status of a task. Completed and Cancelled end it.
 */
enum TaskStatus: string
{
    case Open = 'open';
    case Started = 'started';
    case Blocked = 'blocked';
    case Testing = 'testing';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * Whether the task has ended.
     */
    public function isEnded(): bool
    {
        return $this === self::Completed || $this === self::Cancelled;
    }
}
