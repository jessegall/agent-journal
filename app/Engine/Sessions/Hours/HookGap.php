<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Hours;

use App\Engine\Data\JournalDto;

/**
 * The time an agent let pass between the answer to one hook and its next.
 */
final class HookGap extends JournalDto
{
    /**
     * @param  int  $milliseconds
     * @param  bool  $isBeside  whether the hook came before the answer to the other, as with two tools side by side
     * @param  bool  $isShorterThanWork  whether it was shorter than the recording of the hook before it and what followed
     */
    public function __construct(
        public readonly int $milliseconds,
        public readonly bool $isBeside,
        public readonly bool $isShorterThanWork,
    ) {}

    /**
     * The gap between an answer and a hook that came in, both in seconds of the clock.
     */
    public static function between(float $repliedAt, int $workMs, float $cameAt): self
    {
        $milliseconds = HookTiming::millisecondsBetween($repliedAt, $cameAt);

        return new self($milliseconds, $cameAt < $repliedAt, $milliseconds < $workMs);
    }
}
