<?php

declare(strict_types=1);

namespace App\Http\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Until when the words for the age of a moment hold, such as "5 minutes ago", so a list knows when to write them again.
 */
final readonly class AgeWords
{
    /**
     * The minutes in an hour.
     */
    private const int HOUR = 60;

    /**
     * The minutes in a day.
     */
    private const int DAY = 1440;

    /**
     * When the words for how long ago the moment was change: each minute, after an hour each hour, after a day each day.
     */
    public static function agoHoldsUntil(CarbonInterface $moment): CarbonImmutable
    {
        $age = self::minutesSince($moment);

        return self::endOfStep($moment, match (true) {
            $age < self::HOUR => 1,
            $age < self::DAY => self::HOUR,
            default => self::DAY,
        });
    }

    /**
     * When the count of whole minutes since the moment changes.
     */
    public static function minutesHoldUntil(CarbonInterface $moment): CarbonImmutable
    {
        return self::endOfStep($moment, 1);
    }

    /**
     * When the step of this many minutes since the moment ends.
     */
    private static function endOfStep(CarbonInterface $moment, int $minutes): CarbonImmutable
    {
        $steps = intdiv(self::minutesSince($moment), $minutes) + 1;

        return $moment->toImmutable()->addMinutes($steps * $minutes);
    }

    /**
     * The whole minutes since the moment; 0 for one that is still to come.
     */
    private static function minutesSince(CarbonInterface $moment): int
    {
        return max(0, (int) $moment->diffInMinutes(CarbonImmutable::now()));
    }
}
