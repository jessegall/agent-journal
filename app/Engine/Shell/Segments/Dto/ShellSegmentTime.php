<?php

declare(strict_types=1);

namespace App\Engine\Shell\Segments\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Shell\Data\ShellSegmentRunData;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * When one wrapped segment of a shell line started and stopped, with the call it belongs to, its text and the code it
 * ended with.
 */
final class ShellSegmentTime extends JournalDto
{
    /**
     * @param  string  $id
     * @param  string  $callId  the id the journal saved the shell tool request under, or the background process's id
     * @param  string  $text
     * @param  Option<float>  $startedAt  seconds since the epoch
     * @param  Option<float>  $stoppedAt  seconds since the epoch
     * @param  Option<int>  $exitCode
     * @param  string  $actorId  the actor that owns the segment
     * @param  bool  $isOfNative  whether a native child of the actor runs it
     * @param  bool  $isOfJournal  whether the journal runs it for itself, such as to read a folder
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $callId,
        public readonly string $text,
        public readonly Option $startedAt,
        public readonly Option $stoppedAt,
        public readonly Option $exitCode,
        private readonly string $actorId,
        public readonly bool $isOfNative = false,
        public readonly bool $isOfJournal = false,
    ) {}

    /**
     * The actor that owns this segment.
     */
    public function actorId(): string
    {
        return $this->actorId;
    }

    /**
     * Whether the segment started and did not stop since; the late report of an earlier round of a loop is no stop.
     */
    public function isRunning(): bool
    {
        return $this->startedAt->filterNot($this->isStoppedSince(...))->isDefined();
    }

    /**
     * Whether the segment started at the time or after it, and did not stop yet.
     */
    public function isRunningSince(CarbonInterface $since): bool
    {
        $startedAt = $this->startedAt->filter(static fn (float $at): bool => $at >= $since->getTimestamp());

        return $startedAt->isDefined() && $this->isRunning();
    }

    /**
     * Whether the segment started when the run did or after it.
     */
    public function isStartedSince(ShellSegmentRunData $run): bool
    {
        return $this->startedAt->filter(static fn (float $start): bool => $start >= $run->startedAt)->isDefined();
    }

    /**
     * Whether the segment stopped at the time or after it.
     */
    public function isStoppedSince(float $time): bool
    {
        return $this->stoppedAt->filter(static fn (float $end): bool => $end >= $time)->isDefined();
    }
}
