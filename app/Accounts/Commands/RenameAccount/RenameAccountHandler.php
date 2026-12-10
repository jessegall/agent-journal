<?php

declare(strict_types=1);

namespace App\Accounts\Commands\RenameAccount;

use App\Accounts\Models\Account;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Accounts\AccountResolver;
use App\Support\Resolver\Attributes\Bind;

final readonly class RenameAccountHandler implements CommandHandler
{
    /**
     * @param  AccountResolver<Account>  $account
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private AccountResolver $account,

    ) {}

    public function handle(RenameAccountCommand $command): void
    {
        $account = $this->account->resolve();

        $account->rename($command->label);
    }
}
