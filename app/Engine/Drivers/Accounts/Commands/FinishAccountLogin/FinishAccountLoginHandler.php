<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\FinishAccountLogin;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Data\FailAccountLoginData;
use App\Engine\Drivers\Accounts\Dto\DefaultAccountLabel;
use App\Engine\Drivers\Accounts\Jobs\PublishAccountLogin;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use Generator;

#[Handles(FinishAccountLoginCommand::class)]
final readonly class FinishAccountLoginHandler extends CommandHandler
{
    /**
     * Connects the account the login's folder holds, renews the login of the account signed in to again or already
     * connected under the same name, or fails the login with the reason.
     *
     * @param  FinishAccountLoginCommand  $command
     * @param  AccountLogin  $login
     * @return Generator<int, PublishAccountLogin, mixed, AccountLogin>
     */
    public function handle(FinishAccountLoginCommand $command, AccountLogin $login): Generator
    {
        if (! $command->isLoginHeld) {
            $login->fail(FailAccountLoginData::from([
                'failure' => $command->failure,
                'failureType' => $command->failureType,
            ]));

            return $login;
        }

        foreach ($login->renewedAccount($command->accountName) as $account) {
            yield new PublishAccountLogin($account->id, $command->loginId);

            $account->renewLogin();

            $login->markConnected();

            return $login;
        }

        foreach ($login->connectedAccount($command->accountName) as $account) {
            yield new PublishAccountLogin($account->id, $command->loginId);

            return self::failRenewed($account, $login);
        }

        return self::connect($command, $login);
    }

    /**
     * Notes that the login of the account connected already is renewed, and fails this login with that reason.
     */
    private static function failRenewed(Account $account, AccountLogin $login): AccountLogin
    {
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

        $taken = Account::query()->labelledLike($base)->count();
        $default = new DefaultAccountLabel($base, $taken);

        Account::createForLogin($login, $default, $command->accountName);

        $login->markConnected();

        return $login;
    }
}
