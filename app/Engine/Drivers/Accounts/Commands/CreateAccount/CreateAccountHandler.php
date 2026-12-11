<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\CreateAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Drivers\Accounts\LoginFiles;
use App\Engine\Drivers\Accounts\Models\Account;

#[Handles(CreateAccountCommand::class)]
final readonly class CreateAccountHandler extends CommandHandler
{
    public function __construct(private LoginFiles $logins) {}

    /**
     * Writes the provider's login from the pasted secret and creates the account once its folder holds it.
     */
    public function handle(CreateAccountData $data): Account
    {
        $login = $data->provider->loginFileContentsFor($data->secret);

        $this->logins->write($data->folderId, $data->provider, $login);

        $isLoginHeld = $this->logins->hasLogin($data->folderId, $data->provider);

        return Account::create($data, $isLoginHeld);
    }
}
