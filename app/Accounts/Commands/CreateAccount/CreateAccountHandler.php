<?php

declare(strict_types=1);

namespace App\Accounts\Commands\CreateAccount;

use App\Accounts\Models\Account;
use App\Bus\Contracts\CommandHandler;

/**
 * Makes the account.
 *
 * @deprecated
 */
final readonly class CreateAccountHandler implements CommandHandler
{
    public function handle(CreateAccountCommand $command): Account
    {
        return Account::create($command->driver, $command->label, $command->method);
    }
}
