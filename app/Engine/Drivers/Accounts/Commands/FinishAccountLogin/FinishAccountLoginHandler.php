<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\FinishAccountLogin;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Data\FailAccountLoginData;
use App\Engine\Drivers\Accounts\Dto\DefaultAccountLabel;
use App\Engine\Drivers\Accounts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Options\Option;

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
        if (! $command->isLoginHeld) {
            $login->fail(FailAccountLoginData::from(['failure' => $command->failure]));

            return $login;
        }

        $connected = $command->accountName->flatMap(
            static fn (string $name): Option => Account::query()->heldFor($login->provider)->named($name)->option(),
        );

        foreach ($connected as $account) {
            return $this->renewConnected($account, $command, $login);
        }

        return self::connect($command, $login);
    }

    /**
     * Renews the login of the account connected already, and fails this login with that reason.
     */
    private function renewConnected(
        Account $account,
        FinishAccountLoginCommand $command,
        AccountLogin $login,
    ): AccountLogin {
        $this->logins->renew($account->id, $command->loginId, $login->provider);

        $account->renewLogin();

        $failure = __('core.engine.drivers.accounts.finish_login.already_connected');

        $login->fail(FailAccountLoginData::from(['failure' => $failure]));

        return $login;
    }

    /**
     * Connects a new account with the login.
     */
    private static function connect(FinishAccountLoginCommand $command, AccountLogin $login): AccountLogin
    {
        $base = DefaultAccountLabel::baseOf($login->provider);

        $default = DefaultAccountLabel::from([
            'base' => $base,
            'taken' => Account::query()->labelledLike($base)->count(),
        ]);

        Account::createForLogin($login, $default, $command->accountName);

        $login->markConnected();

        return $login;
    }
}
