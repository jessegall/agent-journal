<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\UpdateAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Data\UpdateAccountData;
use App\Engine\Drivers\Accounts\Models\Account;

#[Handles(UpdateAccountCommand::class)]
final readonly class UpdateAccountHandler extends CommandHandler
{
    /**
     * Gives the account its new name.
     */
    public function handle(Account $account, UpdateAccountData $data): Account
    {
        $account->updateWith($data);

        return $account;
    }
}
