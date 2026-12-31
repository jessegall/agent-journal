<?php

declare(strict_types=1);

namespace Domain\Automation\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How a time comes back: not at all, on days at the same time on the clock, or every so many hours or minutes.
 */
enum RepeatType: string
{
    use ComparesSelf;

    case Once = 'once';
    case EveryDay = 'every_day';
    case Weekdays = 'weekdays';
    case ChosenDays = 'chosen_days';
    case EveryMonth = 'every_month';
    case Hours = 'hours';
    case Minutes = 'minutes';

    /**
     * Whether it counts a fixed span from the first time and holds to no time on the clock.
     */
    public function isInterval(): bool
    {
        return $this === self::Hours || $this === self::Minutes;
    }
}
