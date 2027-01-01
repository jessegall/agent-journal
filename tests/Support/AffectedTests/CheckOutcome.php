<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

/**
 * How a part of a check ended, in the words of its summary.
 */
enum CheckOutcome: string
{
    case Passed = 'Passed';
    case Failed = 'Failed';
    case RanOutOfTime = 'Ran out of time';
    case Skipped = 'Skipped';

    /**
     * Passed or failed; skipped for a part that had nothing to check.
     */
    public static function of(bool|null $passed): self
    {
        return match ($passed) {
            true => self::Passed,
            false => self::Failed,
            null => self::Skipped,
        };
    }

    /**
     * How parts ended together: a failure counts before running out of time, and a skipped part counts for nothing.
     *
     * @param  list<self>  $outcomes
     * @return self
     */
    public static function worstOf(array $outcomes): self
    {
        foreach ([self::Failed, self::RanOutOfTime, self::Passed] as $worst) {
            if (in_array($worst, $outcomes, true)) {
                return $worst;
            }
        }

        return self::Skipped;
    }

    /**
     * Whether the check as a whole may still pass with a part that ended like this.
     */
    public function isGood(): bool
    {
        return $this === self::Passed || $this === self::Skipped;
    }
}
