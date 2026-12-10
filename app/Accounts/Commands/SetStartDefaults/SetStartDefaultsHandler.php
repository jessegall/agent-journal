<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SetStartDefaults;

use App\Accounts\Models\Account;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Accounts\AccountResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use Illuminate\Support\Collection;

/**
 * @deprecated
 */
final readonly class SetStartDefaultsHandler implements CommandHandler
{
    /**
     * @param  AccountResolver<Account>  $account
     * @param  AccountResolver<Collection<int, Account>>  $accounts
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private AccountResolver $account,

        #[Many, Lock]
        private AccountResolver $accounts,

    ) {}

    /**
     * A new default account of a driver takes the place of the one before it.
     */
    public function handle(SetStartDefaultsCommand $command): void
    {
        $account = $this->account->ofDriverOfAccount($command->accountId)->byId($command->accountId)->resolve();

        $isDefault = $command->isDefault;

        if ($isDefault) {
            $this->endOtherDefaults($account);
        }

        $account->setStartDefaults($command->model, $command->effort, $isDefault);
    }

    /**
     * The driver's other default accounts stop being a default.
     */
    private function endOtherDefaults(Account $account): void
    {
        foreach ($this->accounts->ofDriverOfAccount($account->id)->startDefault()->resolve() as $default) {
            if ($default->isNot($account)) {
                $default->setStartDefaults($default->start_model, $default->start_effort, false);
            }
        }
    }
}
