<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Hours;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * How long one hook of an agent took, with only its sort and no word of what it was about. Each length is in
 * milliseconds.
 */
final class HookTiming extends JournalDto
{
    /**
     * @param  string  $actorId  whose hook it was
     * @param  string  $driver
     * @param  string  $hookType
     * @param  string  $toolType  the sort of the tool; none for a hook about no tool
     * @param  bool  $isRefused
     * @param  bool  $isSpoken  whether the agent got a line with the answer
     * @param  float  $cameAt  when it came in, in seconds of the clock
     * @param  float  $repliedAt  when its answer was ready, in seconds of the clock
     * @param  int  $walkedMs  the walk of the states
     * @param  int  $recordedMs  the recording and all that followed before the answer
     * @param  int  $afterMs  all that followed after the answer
     * @param  Option<int>  $lineMs  the reading, judging and rewriting of a shell line; none for a hook without one
     * @param  Option<int>  $doorMs  the wait at the front door before it came in; none when the door gave no time
     */
    public function __construct(
        public readonly string $actorId,
        public readonly string $driver,
        public readonly string $hookType,
        public readonly string $toolType,
        public readonly bool $isRefused,
        public readonly bool $isSpoken,
        public readonly float $cameAt,
        public readonly float $repliedAt,
        public readonly int $walkedMs,
        public readonly int $recordedMs,
        public readonly int $afterMs,
        public readonly Option $lineMs = new None(),
        public readonly Option $doorMs = new None(),
    ) {}

    /**
     * How long the agent waited for the answer.
     */
    public function repliedMs(): int
    {
        return self::millisecondsBetween($this->cameAt, $this->repliedAt);
    }

    /**
     * The whole milliseconds between two moments of the clock, never below zero.
     */
    public static function millisecondsBetween(float $from, float $to): int
    {
        return max(0, (int) round(($to - $from) * 1000));
    }
}
