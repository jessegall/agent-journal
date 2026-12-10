<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\CreateAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\AccountLogins;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Drivers\Accounts\Models\Account;

#[Handles(CreateAccountCommand::class)]
final readonly class CreateAccountHandler extends CommandHandler
{
    public function __construct(private AccountLogins $logins) {}

    /**
     * Creates the account once its folder holds a login.
     */
    public function handle(CreateAccountData $data): Account
    {
        $isLoginHeld = $this->logins->holds($data->folderId, $data->provider);

        return Account::create($data, $isLoginHeld);
    }
}
