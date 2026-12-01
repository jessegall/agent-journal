<?php

declare(strict_types=1);

namespace App\Accounts\Commands\RenameAccount;

use App\Bus\Contracts\CommandHandler;
use App\Models\Accounts\Account;

final readonly class RenameAccountHandler implements CommandHandler
{
    public function handle(RenameAccountCommand $command): void
    {
        Account::query()->findOrFail($command->accountId)->rename($command->label);
    }
}
