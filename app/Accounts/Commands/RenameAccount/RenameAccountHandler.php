<?php

declare(strict_types=1);

namespace App\Accounts\Commands\RenameAccount;

use App\Accounts\Models\Account;
use App\Bus\Contracts\CommandHandler;

final readonly class RenameAccountHandler implements CommandHandler
{
    public function handle(RenameAccountCommand $command): void
    {
        $account = Account::query()->findOrFail($command->accountId);
        $account->rename($command->label);
    }
}
