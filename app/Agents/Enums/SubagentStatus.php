<?php

declare(strict_types=1);

namespace App\Agents\Enums;

/**
 * Where a delegated job stands as its viewer sees it: its child still starting, working or idle with its report owed,
 * or how the job ended.
 */
enum SubagentStatus: string
{
    case Starting = 'starting';
    case Working = 'working';
    case Waiting = 'waiting';
    case Reported = 'reported';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case TimedOut = 'timed_out';

    public static function ofOutcome(SubagentOutcomeType $outcome): self
    {
        return match ($outcome) {
            SubagentOutcomeType::Reported => self::Reported,
            SubagentOutcomeType::Failed => self::Failed,
            SubagentOutcomeType::Cancelled => self::Cancelled,
            SubagentOutcomeType::TimedOut => self::TimedOut,
        };
    }

    /**
     * The badge a set of jobs shows: any failure first, then a child idle with its report owed, then work, then done;
     * no jobs show none.
     *
     * @param  list<self>  $statuses
     */
    public static function badgeOf(array $statuses): self|null
    {
        $byPriority = [
            self::Failed,
            self::TimedOut,
            self::Waiting,
            self::Starting,
            self::Working,
            self::Cancelled,
            self::Reported,
        ];

        foreach ($byPriority as $status) {
            if (in_array($status, $statuses, true)) {
                return $status;
            }
        }

        return null;
    }
}
