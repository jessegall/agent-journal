<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How much of each limit of an account's subscription is used, and when its driver last reported that.
 */
#[TypeScript]
final class AccountLimitsData extends JournalData
{
    /**
     * @param  list<UsageData>  $limits
     * @param  CarbonImmutable  $reportedAt
     */
    public function __construct(
        #[DataCollectionOf(UsageData::class)]
        public readonly array $limits,
        public readonly CarbonImmutable $reportedAt,
    ) {}

    /**
     * The limits of an account's subscription, as of their newest report; none when its driver reported none, as for an
     * API key.
     *
     * @param  list<UsageLimitData>  $limits
     * @return Option<self>
     */
    public static function ofLimits(array $limits): Option
    {
        $reportedAt = new Collection($limits)->max('reportedAt');

        return Option::fromValue($reportedAt)->map(static fn (CarbonImmutable $moment): self => self::from([
            'limits' => UsageData::collect($limits),
            'reportedAt' => $moment,
        ]));
    }
}
