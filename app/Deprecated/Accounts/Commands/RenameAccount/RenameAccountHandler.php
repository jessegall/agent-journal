<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\RenameAccount;

use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Accounts\AccountResolver;
use App\Deprecated\Accounts\Commands\RenameAccount\RenameAccountCommand;

/**
 * @deprecated
 */
final readonly class RenameAccountHandler implements CommandHandler
{
    /**
     * @param  AccountResolver<Account>  $account
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private AccountResolver $account,

    ) {}

    public function handle(RenameAccountCommand $command): void
    {
        $account = $this->account->byId($command->accountId)->resolve();

        $account->rename($command->label);
    }
}
