<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Deprecated\Processes\Enums\RunLogicalResult;

/**
 * How a shown run stands in the conversation it started from.
 *
 * @deprecated
 */
enum RunPresentation: string
{
    case Starting = 'starting';
    case Running = 'running';
    case Finished = 'finished';
    case Stopped = 'stopped';
    case Failed = 'failed';
    case Lost = 'lost';

    /**
     * How a run with this result ends: a success finished, a stop stopped, a failure failed, and an unknown result,
     * which only a loss leaves, lost.
     */
    public static function ofResult(RunLogicalResult $result): self
    {
        return match ($result) {
            RunLogicalResult::Succeeded => self::Finished,
            RunLogicalResult::Stopped => self::Stopped,
            RunLogicalResult::Failed => self::Failed,
            RunLogicalResult::Unknown => self::Lost,
        };
    }

    public function hasEnded(): bool
    {
        return $this !== self::Starting && $this !== self::Running;
    }
}
