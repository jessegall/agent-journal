<?php

declare(strict_types=1);

namespace App\Http\View\Accounts;

use App\Accounts\Data\AccountRowData;
use App\Http\Pages\ListPage\Data\ListPageRowData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One account in the Accounts list, with what its own row draws besides its label: its driver, usage and sign-in state.
 */
#[TypeScript]
final class AccountListRowData extends ListPageRowData
{
    public function __construct(string $key, string $label, string|null $href, public readonly AccountRowData $account)
    {
        parent::__construct(key: $key, label: $label, href: $href);
    }
}
