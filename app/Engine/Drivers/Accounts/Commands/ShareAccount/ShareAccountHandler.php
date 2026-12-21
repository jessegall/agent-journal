<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\ShareAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Models\User;

#[Handles(ShareAccountCommand::class)]
final readonly class ShareAccountHandler extends CommandHandler
{
    /**
     * Shares the account, or stops sharing it.
     */
    public function handle(ShareAccountCommand $command, Account $account): Account
    {
        foreach ($command->userId as $userId) {
            $account->shareWith(User::query()->findOrFail($userId)->id, $command->isAllowed);

            return $account;
        }

        $account->shareWithEveryone($command->isAllowed);

        return $account;
    }
}
