<?php

declare(strict_types=1);

namespace Domain\Reminders\Enums;

/**
 * Where a reminder stands. Done and Cancelled end it.
 */
enum ReminderStatus: string
{
    case Waiting = 'waiting';
    case Done = 'done';
    case Cancelled = 'cancelled';

    /**
     * Whether the reminder has ended.
     */
    public function isEnded(): bool
    {
        return $this === self::Done || $this === self::Cancelled;
    }
}
