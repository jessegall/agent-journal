<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\DeleteAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Models\Account;

#[Handles(DeleteAccountCommand::class)]
final readonly class DeleteAccountHandler extends CommandHandler
{
    public function __construct(private LoginFileWriter $logins) {}

    /**
     * Deletes the account, and erases its login so no program can use it any more.
     */
    public function handle(DeleteAccountCommand $command, Account $account): void
    {
        $account->delete();

        $this->logins->erase($command->accountId, $account->provider);
    }
}
