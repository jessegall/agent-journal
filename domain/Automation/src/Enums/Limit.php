<?php

declare(strict_types=1);

namespace Domain\Automation\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;

/**
 * How often an automation may run at most, whatever sets it off.
 */
enum Limit: string
{
    use ComparesSelf;

    case None = 'none';
    case Once = 'once';
    case Hourly = 'hourly';
    case Daily = 'daily';

    /**
     * The first time another run may start after the last one; none when the limit sets no time between two. A day ends
     * at the same time on the clock of the time zone, also when the clock changes.
     *
     * @param  CarbonImmutable  $lastRun
     * @param  string  $timezone
     * @return Option<CarbonImmutable>
     */
    public function nextStartAfter(CarbonImmutable $lastRun, string $timezone): Option
    {
        return match ($this) {
            self::None, self::Once => None::create(),
            self::Hourly => new Some($lastRun->utc()->addHour()),
            self::Daily => new Some($lastRun->setTimezone($timezone)->addDay()->utc()),
        };
    }
}
