<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Enums;

/**
 * What a supervisor reports over its event channel.
 *
 * @deprecated
 */
enum RunEventType: string
{
    case SegmentQueued = 'segment_queued';
    case SegmentStarted = 'segment_started';
    case SegmentStartedInside = 'segment_started_inside';
    case SegmentEnded = 'segment_ended';
    case SegmentSkipped = 'segment_skipped';
    case SegmentStartFailed = 'segment_start_failed';
    case SegmentStopped = 'segment_stopped';
    case SegmentLost = 'segment_lost';
    case RunStopped = 'run_stopped';
    case RunFinished = 'run_finished';
    case Heartbeat = 'heartbeat';

    /**
     * Whether the event ends a segment or the run, so its live update goes out at once.
     */
    public function isTerminal(): bool
    {
        return in_array($this, [
            self::SegmentEnded,
            self::SegmentSkipped,
            self::SegmentStartFailed,
            self::SegmentStopped,
            self::SegmentLost,
            self::RunStopped,
            self::RunFinished,
        ], true);
    }
}
