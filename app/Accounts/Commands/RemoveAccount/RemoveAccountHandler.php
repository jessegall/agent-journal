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

#[Scoped(Account::class, [new IdScope(new EntryValue('command.accountId'))])]
final readonly class RemoveAccountHandler implements CommandHandler
{
    /**
     * @param  AccountResolver<Account>  $account
     */
    public function __construct(
        private AccountLoginService $logins,
        #[ResolvesAs(ModelResolver::ONE)]
        private AccountResolver $account,
    ) {}

    public function handle(RemoveAccountCommand $command): void
    {
        $account = $this->account->resolve();
        $this->logins->remove($account->id);
        $account->remove();
    }
}
