<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\FinishAccountLogin;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Models\AccountLogin;

#[Handles(FinishAccountLoginCommand::class)]
final readonly class FinishAccountLoginHandler extends CommandHandler
{
    /**
     * Connects the account the login's folder holds, or fails the login with the reason.
     */
    public function handle(FinishAccountLoginCommand $command, AccountLogin $login): AccountLogin
    {
        if ($command->isLoginHeld) {
            Account::createForLogin($login, $command->isLoginHeld, $command->accountName);

            $login->markConnected();

            return $login;
        }

        $login->fail($command->failure);

        return $login;
    }
}
