<?php

declare(strict_types=1);

namespace Domain\Tasks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Enums\RecordCardStatus;
use App\Http\Enums\StateTone;

/**
 * The status of a task. Completed and Cancelled end it.
 */
enum TaskStatus: string
{
    use ComparesSelf;
    case Open = 'open';
    case Started = 'started';
    case Blocked = 'blocked';
    case Testing = 'testing';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * The statuses a task ends in.
     *
     * @return list<self>
     */
    public static function endedCases(): array
    {
        $statuses = self::cases();
        $ended = array_filter($statuses, self::isEndedStatus(...));

        return array_values($ended);
    }

    /**
     * The word a task's row names its status by.
     */
    public function label(): string
    {
        return match ($this) {
            self::Open => __('tasks.status.label.open'),
            self::Started => __('tasks.status.label.working'),
            self::Blocked => __('tasks.status.label.blocked'),
            self::Testing => __('tasks.status.label.testing'),
            self::Completed => __('tasks.status.label.done'),
            self::Cancelled => __('tasks.status.label.cancelled'),
        };
    }

    /**
     * The tone a task's state badge shows in.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Open, self::Cancelled => StateTone::Quiet,
            self::Started => StateTone::Busy,
            self::Blocked => StateTone::Warn,
            self::Testing => StateTone::Waiting,
            self::Completed => StateTone::Good,
        };
    }

    /**
     * Whether a task of this status is open, waits on something or has ended, as its card shows it.
     */
    public function cardStatus(): RecordCardStatus
    {
        return match (true) {
            $this->isEnded() => RecordCardStatus::Ended,
            $this === self::Blocked => RecordCardStatus::Waiting,
            default => RecordCardStatus::Open,
        };
    }

    /**
     * Whether the task has ended.
     */
    public function isEnded(): bool
    {
        return $this === self::Completed || $this === self::Cancelled;
    }

    /**
     * Whether a status is one a task ends in.
     */
    private static function isEndedStatus(self $status): bool
    {
        return $status->isEnded();
    }
}
