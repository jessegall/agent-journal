<?php

declare(strict_types=1);

namespace App\Processes\Data;

use App\Processes\Contracts\Events\RunEvents;
use App\Processes\Dtos\SegmentEnd;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Enums\RunEventType;
use App\Processes\Enums\SegmentEndType;
use App\Processes\Exceptions\RunEventWithoutSegment;
use Spatie\LaravelData\Data;

/**
 * One event of a run in the order the host saw it, with the facts its type carries; it is spooled as a line and sent
 * as one event of a batch.
 */
final class RunEvent extends Data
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
     */
    public function applyTo(RunEvents $events): void
    {
        match ($this->type) {
            RunEventType::SegmentQueued => $events->queued($this->segmentKey()),
            RunEventType::SegmentStarted => $events->started($this->segmentKey(), (int) $this->pid, (string) $this->host),
            RunEventType::SegmentStartedInside => $events->startedInside($this->segmentKey(), (string) $this->host),
            RunEventType::SegmentEnded => $events->ended($this->segmentKey(), $this->segmentEnd(), $this->drained === true),
            RunEventType::SegmentSkipped => $events->skipped($this->segmentKey(), (string) $this->because),
            RunEventType::SegmentStartFailed => $events->spawnFailed($this->segmentKey(), (string) $this->reason),
            RunEventType::SegmentStopped => $events->stopped($this->segmentKey(), (string) $this->reason),
            RunEventType::SegmentLost => $events->lost($this->segmentKey()),
            RunEventType::RunStopped => $events->runStopped((string) $this->reason),
            RunEventType::RunFinished => $events->runFinished((int) $this->code),
            RunEventType::Heartbeat => null,
        };
    }

    /**
     * @throws RunEventWithoutSegment
     */
    private function segmentKey(): SegmentKey
    {
        return $this->segment?->key() ?? throw RunEventWithoutSegment::of($this->type);
    }

    private function segmentEnd(): SegmentEnd
    {
        return match ($this->end ?? SegmentEndType::NotYet) {
            SegmentEndType::Exited => SegmentEnd::exited((int) $this->code),
            SegmentEndType::Signalled => SegmentEnd::signalled((int) $this->code),
            SegmentEndType::Unavailable => SegmentEnd::unavailable((string) $this->reason),
            SegmentEndType::NotYet => SegmentEnd::notYet(),
        };
    }
}
