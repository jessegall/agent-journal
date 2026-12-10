<?php

declare(strict_types=1);

namespace Domain\Reminders\Enums;

use App\Engine\Domains\Concerns\EndsOnce;

/**
 * The status of a reminder. Done and Cancelled end it.
 */
enum ReminderStatus: string
{
    use EndsOnce;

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
