<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\DeleteAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\Account;

#[Handles(DeleteAccountCommand::class)]
final readonly class DeleteAccountHandler extends CommandHandler
{
    /**
     * Deletes the account.
     */
    public function handle(Account $account): void
    {
        $account->delete();
    }
}
