<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How much of each limit of an account's subscription is used, and when its program last reported that.
 */
#[TypeScript]
final class AccountLimitsData extends JournalData
{
    /**
     * @param  string  $title  names the account, for a place that shows more than its limits
     * @param  list<UsageData>  $limits
     * @param  CarbonImmutable  $reportedAt
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(UsageData::class)]
        public readonly array $limits,
        public readonly CarbonImmutable $reportedAt,
    ) {}

    /**
     * The limits of the account's subscription; none for an account whose program reported none, as for an API key.
     *
     * @param  Account  $account
     * @return Option<self>
     */
    public static function ofAccount(Account $account): Option
    {
        $reportedAt = $account->usage_limits->toCollection()->max('reportedAt');

        return Option::fromValue($reportedAt)->map(self::ofReport($account, ?));
    }

    /**
     * The limits of the account as they were at its newest report.
     */
    private static function ofReport(Account $account, CarbonImmutable $reportedAt): self
    {
        $title = __('core.usage.limits_of', ['label' => $account->label]);

        return self::from([
            'title' => $title,
            'limits' => UsageData::collect($account->usage_limits->all()),
            'reportedAt' => $reportedAt,
        ]);
    }
}
