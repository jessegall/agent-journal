<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SwitchAccount;

use App\Accounts\AccountNotices;
use App\Bus\Contracts\CommandHandler;
use App\Models\Accounts\Account;
use App\Models\Accounts\ActiveAccount;
use Carbon\CarbonImmutable;

/**
 * Chooses the account under the driver's selection lock and then the account's, the order every start takes, and
 * notifies the owner's pages once that has committed. Choosing the chosen account again changes nothing.
 */
final readonly class SwitchAccountHandler implements CommandHandler
{
    public function __construct(private AccountNotices $notices) {}

    public function handle(SwitchAccountCommand $command): void
    {
        $driver = Account::resolveDriverOf($command->accountId);
        $selection = ActiveAccount::findLockedFor($driver);

        if ($command->expectedChangeNumber !== null) {
            $selection->assertAtChange($command->expectedChangeNumber);
        }

        $account = Account::findLockedForChange($command->accountId);

        $this->notices->resolveOpen($driver, CarbonImmutable::now());

        $selection->switchTo($account);
    }
}
