<?php

declare(strict_types=1);

namespace App\Deprecated\Http\View\Accounts;

use App\Deprecated\Accounts\Data\AccountSummaryData;
use App\Deprecated\Http\Pages\ListPage\Data\ListPageItemData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One account in the Accounts list, with what its own row draws besides its label: its driver, usage and sign-in state.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountListItemData extends ListPageItemData
{
    public function __construct(
        string $key,
        string $label,
        string|null $href,
        public readonly AccountSummaryData $account,
    ) {
        parent::__construct(key: $key, label: $label, href: $href);
    }
}
