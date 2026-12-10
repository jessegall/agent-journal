<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Accounts\Data\AccountNoticeData;

/**
 * The owner's open account notices, shown in the bar of every page.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountNoticesData extends Data
{
    /**
     * @param  list<AccountNoticeData>  $notices
     */
    public function __construct(
        #[DataCollectionOf(AccountNoticeData::class)]
        public readonly array $notices,
    ) {}
}
