<?php

declare(strict_types=1);

namespace App\Accounts\Commands\RemoveAccount;

use App\Accounts\AccountLoginService;
use App\Bus\Contracts\CommandHandler;
use App\Models\Accounts\Account;

final readonly class RemoveAccountHandler implements CommandHandler
{
    public function __construct(private AccountLoginService $logins) {}

    public function handle(RemoveAccountCommand $command): void
    {
        $account = Account::query()->findOrFail($command->accountId);
        $this->logins->remove($account->id);
        $account->remove();
    }
}
