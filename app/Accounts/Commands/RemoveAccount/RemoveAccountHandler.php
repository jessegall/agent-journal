<?php

declare(strict_types=1);

namespace App\Accounts\Commands\RemoveAccount;

use App\Accounts\AccountLoginService;
use App\Accounts\Models\Account;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Accounts\AccountResolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

// ----------[ Resolver Scopes ]----------

#[Scoped(Account::class, [
    new IdScope(new EntryValue('command.accountId')),
])]

// ----------[ Class ]----------

final readonly class RemoveAccountHandler implements CommandHandler
{
    /**
     * @param  AccountResolver<Account>  $account
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE)]
        private AccountResolver $account,

        // ----------[ Dependencies ]----------

        private AccountLoginService $logins,

    ) {}

    public function handle(RemoveAccountCommand $command): void
    {
        $account = $this->account->resolve();
        $this->logins->remove($account->id);
        $account->remove();
    }
}
