<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\FinishAccountLogin;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use PhpOption\Option;

#[Handles(FinishAccountLoginCommand::class)]
final readonly class FinishAccountLoginHandler extends CommandHandler
{
    public function __construct(private LoginFileWriter $logins) {}

    /**
     * Connects the account the login's folder holds, renews the login of the account already connected under the same
     * name, or fails the login with the reason.
     */
    public function handle(FinishAccountLoginCommand $command, AccountLogin $login): AccountLogin
    {
        $connected = $command->accountName->flatMap(
            static fn (string $name): Option => Account::query()->heldFor($login->provider)->named($name)->option(),
        );

        $isAlreadyConnected = $command->isLoginHeld && $connected->isDefined();

        if ($isAlreadyConnected) {
            $account = $connected->get();

            $this->logins->renew($account->id, $login->id, $login->provider);

            $account->renewLogin();

            $login->fail(__('core.engine.drivers.accounts.finish_login.already_connected'));

            return $login;
        }

        if ($command->isLoginHeld) {
            Account::createForLogin($login, $command->accountName);

            $login->markConnected();

            return $login;
        }

        $login->fail($command->failure);

        return $login;
    }
}
