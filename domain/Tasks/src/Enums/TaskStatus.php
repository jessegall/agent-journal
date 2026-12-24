<?php

declare(strict_types=1);

namespace Domain\Tasks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Data\ListItemGroupData;
use App\Http\Enums\IconStatus;
use App\Http\Enums\StateTone;
use App\Http\Pages\Contracts\ListedStatus;
use Override;

/**
 * The status of a task. Completed and Cancelled end it.
 */
enum TaskStatus: string implements ListedStatus
{
    use ComparesSelf;
    case Open = 'open';
    case Started = 'started';
    case Blocked = 'blocked';
    case Testing = 'testing';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * The statuses in the order their groups stand; a cancelled task stands among the completed ones.
     */
    private const array GROUP_ORDER = [
        self::Started,
        self::Testing,
        self::Blocked,
        self::Open,
        self::Completed,
    ];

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
            self::Started => __('tasks.status.label.started'),
            self::Blocked => __('tasks.status.label.blocked'),
            self::Testing => __('tasks.status.label.testing'),
            self::Completed => __('tasks.status.label.completed'),
            self::Cancelled => __('tasks.status.label.cancelled'),
        };
    }

    /**
     * The group a task of the status stands in, those that ended folded.
     */
    #[Override]
    public function group(): ListItemGroupData
    {
        if ($this->isEnded()) {
            return ListItemGroupData::ofStatus(self::Completed, __('tasks.status.group.ended'), self::GROUP_ORDER, true);
        }

        return ListItemGroupData::ofStatus($this, $this->label(), self::GROUP_ORDER, false);
    }

    /**
     * The state the task's icon shows.
     */
    public function iconStatus(): IconStatus
    {
        return match ($this) {
            self::Open => IconStatus::Open,
            self::Started => IconStatus::Working,
            self::Blocked => IconStatus::Waiting,
            self::Testing => IconStatus::Testing,
            self::Completed => IconStatus::Done,
            self::Cancelled => IconStatus::Cancelled,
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
     * Whether the task has ended.
     */
    public function isEnded(): bool
    {
        return $this === self::Completed || $this === self::Cancelled;
    }

    /**
     * Whether the task keeps an outcome in this status: what was done or why it was cancelled once it ended, or why it is
     * blocked.
     */
    public function hasOutcome(): bool
    {
        return $this->isEnded() || $this === self::Blocked;
    }

    /**
     * Whether somebody works on the task now, or tries what was done.
     */
    public function isWorkedOn(): bool
    {
        return $this === self::Started || $this === self::Testing;
    }

    /**
     * Whether somebody works on the task or waits to go on with it, so it needs a holder.
     */
    public function isInHand(): bool
    {
        return ! $this->isEnded() && $this !== self::Open;
    }

    /**
     * Whether a status is one a task ends in.
     */
    private static function isEndedStatus(self $status): bool
    {
        return $status->isEnded();
    }
}
