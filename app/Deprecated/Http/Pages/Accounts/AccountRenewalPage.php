<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Accounts;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Pages\Accounts\Resolvers\AccountRenewedDataResolver;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Http\Pages\Accounts\AccountsNewPage;

/**
 * The add-account sign-in opened on one account to sign it in again, at its own address.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountRenewalPage extends AccountsNewPage
{
    public const string ROUTE = 'accounts.renewal';

    #[DataResolver(AccountRenewedDataResolver::class)]
    public string $renewed;

    protected function selectedKey(): string
    {
        return $this->renewed;
    }
}
