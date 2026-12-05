<?php

declare(strict_types=1);

namespace App\Http\Pages\Accounts;

use App\Http\Pages\Accounts\Resolvers\AccountRenewedResolver;
use App\Http\Pages\Attributes\Resolver;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add-account sign-in opened on one account to sign it in again, at its own address.
 */
#[TypeScript]
final class AccountRenewalPage extends AccountsNewPage
{
    public const string ROUTE = 'accounts.renewal';

    #[Resolver(AccountRenewedResolver::class)]
    public string $renewed;

    protected function selectedKey(): string
    {
        return $this->renewed;
    }
}
