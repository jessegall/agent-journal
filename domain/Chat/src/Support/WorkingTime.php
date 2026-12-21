<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

/**
 * How long an agent worked, as a user reads it: under a minute, 12 min or 5 h 35 min.
 */
final readonly class WorkingTime
{
    /**
     * The minutes in an hour.
     */
    private const int HOUR = 60;

    /**
     * The whole minutes as a text.
     */
    public static function of(int $minutes): string
    {
        if ($minutes < self::HOUR) {
            return trans_choice('chat.working_time.minutes', $minutes);
        }

        return __('chat.working_time.hours', [
            'hours' => intdiv($minutes, self::HOUR),
            'minutes' => $minutes % self::HOUR,
        ]);
    }
}
