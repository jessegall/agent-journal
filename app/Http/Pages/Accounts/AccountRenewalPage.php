<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts;

use App\Http\Attributes\DataResolver;
use App\Http\Pages\Accounts\Resolvers\AccountRenewedDataResolver;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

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
