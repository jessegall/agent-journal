<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Deprecated\Processes\Data\ProcessEventFact;
use App\Deprecated\Processes\Enums\RunEventType;
use App\Deprecated\Processes\Enums\SegmentEndType;
use App\Deprecated\Processes\Exceptions\RunEventWithoutSegment;
use Spatie\LaravelData\Dto;
use App\Deprecated\Processes\Dtos\RunSegment;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Dtos\SegmentEnd;

/**
 * One event of a run in the order the host saw it, with the facts its type carries; it is spooled as a line and sent
 * as one event of a batch.
 *
 * @deprecated
 */
final class RunEvent extends Dto
{
    public function __construct(
        public readonly int $sequence,
        public readonly RunEventType $type,
        public readonly RunSegment|null $segment = null,
        public readonly int|null $pid = null,
        public readonly string|null $host = null,
        public readonly SegmentEndType|null $end = null,
        public readonly int|null $code = null,
        public readonly string|null $reason = null,
        public readonly bool|null $drained = null,
        public readonly string|null $because = null,
    ) {}

    /**
     * Applies the event to where the run's events go; a heartbeat carries no segment change.
     *
     * What the event records at its place, as the fact a replay is compared with.
     */
    public function fact(): ProcessEventFact
    {
        return match ($this->type) {
            RunEventType::SegmentQueued => ProcessEventFact::segmentQueued($this->segmentKey()),
            RunEventType::SegmentStarted => ProcessEventFact::segmentStarted($this->segmentKey(), (int) $this->pid),
            RunEventType::SegmentStartedInside => ProcessEventFact::segmentStartedInside($this->segmentKey()),
            RunEventType::SegmentEnded => ProcessEventFact::segmentEnded($this->segmentKey(), $this->segmentEnd()),
            RunEventType::SegmentSkipped => ProcessEventFact::segmentSkipped($this->segmentKey(), (string) $this->because),
            RunEventType::SegmentStartFailed => ProcessEventFact::segmentStartFailed($this->segmentKey(), (string) $this->reason),
            RunEventType::SegmentStopped => ProcessEventFact::segmentStopped($this->segmentKey(), (string) $this->reason),
            RunEventType::SegmentLost => ProcessEventFact::segmentLost($this->segmentKey()),
            RunEventType::RunStopped => ProcessEventFact::runStopped((string) $this->reason),
            RunEventType::RunFinished => ProcessEventFact::runFinished((int) $this->code),
            RunEventType::Heartbeat => throw RunEventWithoutSegment::of($this->type),
        };
    }

    /**
     * @throws RunEventWithoutSegment
     */
    public function segmentKey(): SegmentKey
    {
        return $this->segment?->key() ?? throw RunEventWithoutSegment::of($this->type);
    }

    public function segmentEnd(): SegmentEnd
    {
        $type = $this->end ?? SegmentEndType::NotYet;

        return SegmentEnd::described($type, $this->code, $this->reason);
    }
}
