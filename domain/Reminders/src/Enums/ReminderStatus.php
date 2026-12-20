<?php

declare(strict_types=1);

namespace Domain\Reminders\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Domains\Concerns\StaysEnded;
use App\Http\Enums\IconStatus;

/**
 * The status of a reminder. Done and Cancelled end it.
 */
enum ReminderStatus: string
{
    use ComparesSelf;
    use StaysEnded;

    case Waiting = 'waiting';
    case Done = 'done';
    case Cancelled = 'cancelled';

    /**
     * The word a reminder's row names its status by.
     */
    public function label(): string
    {
        return match ($this) {
            self::Waiting => __('reminders.status.label.waiting'),
            self::Done => __('reminders.status.label.done'),
            self::Cancelled => __('reminders.status.label.cancelled'),
        };
    }

    /**
     * The state the reminder's icon shows.
     */
    public function iconStatus(): IconStatus
    {
        return match ($this) {
            self::Waiting => IconStatus::Open,
            self::Done => IconStatus::Done,
            self::Cancelled => IconStatus::Cancelled,
        };
    }

    /**
     * Whether the reminder has ended.
     */
    public function isEnded(): bool
    {
        return $this === self::Done || $this === self::Cancelled;
    }
}
