<?php

declare(strict_types=1);

namespace App\Accounts\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Accounts\Resources\SignInAttemptData;

/**
 * The owner's saved accounts, by driver and name, each driver's current choice, and the recent sign-ins.
 */
#[TypeScript]
final class AccountListData extends Data
{
    /**
     * @param  list<AccountRowData>  $rows
     * @param  list<SignInAttemptData>  $attempts
     * @param  list<DriverMethodsData>  $methods
     */
    public function __construct(
        #[DataCollectionOf(AccountRowData::class)]
        public readonly array $rows,
        #[DataCollectionOf(SignInAttemptData::class)]
        public readonly array $attempts,
        #[DataCollectionOf(DriverMethodsData::class)]
        public readonly array $methods,
    ) {}
}
