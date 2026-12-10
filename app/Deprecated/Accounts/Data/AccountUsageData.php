<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Accounts\Data\AccountUsageWindowData;
use App\Deprecated\Accounts\Data\AccountMonthCostData;
use App\Deprecated\Accounts\Data\AccountThreadTokensData;

/**
 * The usage an account's drivers reported: its limit windows in the current sign-in, the cost observed this UTC
 * month and the newest thread token count, each only when one was reported.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountUsageData extends Data
{
    /**
     * @param  list<AccountUsageWindowData>  $windows
     */
    public function __construct(
        #[DataCollectionOf(AccountUsageWindowData::class)]
        public readonly array $windows,
        public readonly AccountMonthCostData|Optional $monthCost,
        public readonly AccountThreadTokensData|Optional $latestThread,
    ) {}
}
