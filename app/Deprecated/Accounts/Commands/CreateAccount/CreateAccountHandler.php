<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\CreateAccount;

use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Accounts\Commands\CreateAccount\CreateAccountCommand;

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
