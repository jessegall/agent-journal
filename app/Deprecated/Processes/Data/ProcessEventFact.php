<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use App\Deprecated\Processes\Dtos\SegmentEnd;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Models\ProcessEvent;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One event of a run as it is kept: its type and the facts that type stores, built only by the event it is. A
 * conflict names the sequence it conflicts with and the facts that came under it.
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class ProcessEventFact extends Data
{
    public function __construct(
        public readonly string $type,
        public readonly string|null $segment = null,
        public readonly int|null $pid = null,
        public readonly string|null $end = null,
        public readonly int|null $code = null,
        public readonly string|null $because = null,
        public readonly string|null $reason = null,
        public readonly int|null $rootStatus = null,
        public readonly int|null $conflictsWith = null,
        public readonly self|null $conflicting = null,
    ) {}

    public static function segmentQueued(SegmentKey $segment): self
    {
        return new self('segment_queued', segment: $segment->name());
    }

    public static function segmentStarted(SegmentKey $segment, int $pid): self
    {
        return new self('segment_started', segment: $segment->name(), pid: $pid);
    }

    /**
     * A segment that runs inside its parent's process, so it has no pid of its own.
     */
    public static function segmentStartedInside(SegmentKey $segment): self
    {
        return new self('segment_started', segment: $segment->name());
    }

    public static function segmentEnded(SegmentKey $segment, SegmentEnd $end): self
    {
        return new self('segment_ended', segment: $segment->name(), end: $end->type->value, code: $end->code);
    }

    public static function segmentSkipped(SegmentKey $segment, string $controllingResult): self
    {
        return new self('segment_skipped', segment: $segment->name(), because: $controllingResult);
    }

    public static function segmentStartFailed(SegmentKey $segment, string $reason): self
    {
        return new self('segment_start_failed', segment: $segment->name(), reason: $reason);
    }

    public static function segmentStopped(SegmentKey $segment, string $reason): self
    {
        return new self('segment_stopped', segment: $segment->name(), reason: $reason);
    }

    public static function segmentLost(SegmentKey $segment): self
    {
        return new self('segment_lost', segment: $segment->name());
    }

    public static function runStopped(string $reason): self
    {
        return new self('run_stopped', reason: $reason);
    }

    public static function runFinished(int $rootStatus): self
    {
        return new self('run_finished', rootStatus: $rootStatus);
    }

    /**
     * An event that came under a sequence another event already holds: the journal's own error, naming both.
     */
    public static function conflict(int $sequence, self $conflicting): self
    {
        return new self(ProcessEvent::OPERATIONAL_ERROR, conflictsWith: $sequence, conflicting: $conflicting);
    }
}
