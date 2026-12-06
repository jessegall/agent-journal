<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SetStartDefaults;

use App\Accounts\Models\Account;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Accounts\AccountResolver;
use App\Resolvers\Accounts\Scopes\AccountDriverScope;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\EntryValue;
use Illuminate\Support\Collection;

// ----------[ Resolver Scopes ]----------

#[Scoped(Account::class, [
    new AccountDriverScope(new EntryValue('command.accountId')),
])]

final readonly class SetStartDefaultsHandler implements CommandHandler
{
    /**
     * @param  AccountResolver<Account>  $account
     * @param  AccountResolver<Collection<int, Account>>  $accounts
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AccountResolver $account,

        #[Resolve(Resolve::COLLECTION), Lock]
        private AccountResolver $accounts,

    ) {}

    /**
     * A new default account of a driver takes the place of the one before it.
     */
    public function handle(SetStartDefaultsCommand $command): void
    {
        $account = $this->account->resolve();

        if ($command->isDefault) {
            $this->endOtherDefaults($account);
        }

        $account->setStartDefaults($command->model, $command->effort, $command->isDefault);
    }

    /**
     * The driver's other default accounts stop being a default.
     */
    private function endOtherDefaults(Account $account): void
    {
        foreach ($this->accounts->startDefault()->resolve() as $default) {
            if ($default->isNot($account)) {
                $default->setStartDefaults($default->start_model, $default->start_effort, false);
            }
        }
    }
}
