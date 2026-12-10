<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\RemoveAccount;

use App\Deprecated\Accounts\AccountLoginService;
use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Accounts\AccountResolver;
use App\Deprecated\Accounts\Commands\RemoveAccount\RemoveAccountCommand;

/**
 * @deprecated
 */
final readonly class RemoveAccountHandler implements CommandHandler
{
    /**
     * @param  AccountResolver<Account>  $account
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private AccountResolver $account,

        // ----------[ Dependencies ]----------

        private AccountLoginService $logins,

    ) {}

    public function handle(RemoveAccountCommand $command): void
    {
        $account = $this->account->byId($command->accountId)->resolve();

        $this->logins->remove($account->id);
        $account->remove();
    }
}
