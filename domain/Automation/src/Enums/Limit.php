<?php

declare(strict_types=1);

namespace Domain\Automation\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How often an automation may run at most, whatever sets it off.
 */
#[TypeScript]
enum Limit: string
{
    use ComparesSelf;

    case None = 'none';
    case Once = 'once';
    case Hourly = 'hourly';
    case Daily = 'daily';

    /**
     * The first time another run may start after the last one, measured in elapsed hours.
     *
     * @param  CarbonImmutable  $lastRun
     * @return Option<CarbonImmutable>
     */
    public function nextStartAfter(CarbonImmutable $lastRun): Option
    {
        return match ($this) {
            self::None, self::Once => None::create(),
            self::Hourly => new Some($lastRun->utc()->addHour()),
            self::Daily => new Some($lastRun->utc()->addHours(24)),
        };
    }
}
