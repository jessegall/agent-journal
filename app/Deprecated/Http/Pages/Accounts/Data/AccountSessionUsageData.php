<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Accounts\Data;

use App\Deprecated\Accounts\Data\AccountStartData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The sessions of the chosen account: how many run on it and its recent starts, newest first.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountSessionUsageData extends Data
{
    /**
     * @param  list<AccountStartData>  $recentStarts
     */
    public function __construct(
        public readonly int $runningCount,
        #[DataCollectionOf(AccountStartData::class)]
        public readonly array $recentStarts,
    ) {}
}
