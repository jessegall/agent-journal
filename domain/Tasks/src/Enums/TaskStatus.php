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
     * The statuses a task ends in.
     *
     * @return list<self>
     */
    public static function endedCases(): array
    {
        $statuses = self::cases();
        $ended = array_filter($statuses, self::hasEnded(...));

        return array_values($ended);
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
    private static function hasEnded(self $status): bool
    {
        return $status->isEnded();
    }
}
