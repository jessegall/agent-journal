<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Accounts\Data\AccountSummaryData;
use App\Deprecated\Accounts\Data\SignInAttemptData;
use App\Deprecated\Accounts\Data\DriverMethodsData;

/**
 * The owner's saved accounts, by driver and name, each driver's current choice, and the recent sign-ins.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountListData extends Data
{
    /**
     * @param  list<AccountSummaryData>  $records
     * @param  list<SignInAttemptData>  $attempts
     * @param  list<DriverMethodsData>  $methods
     */
    public function __construct(
        #[DataCollectionOf(AccountSummaryData::class)]
        public readonly array $records,
        #[DataCollectionOf(SignInAttemptData::class)]
        public readonly array $attempts,
        #[DataCollectionOf(DriverMethodsData::class)]
        public readonly array $methods,
    ) {}
}
