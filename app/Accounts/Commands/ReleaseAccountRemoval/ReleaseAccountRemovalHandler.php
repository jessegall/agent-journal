<?php

declare(strict_types=1);

namespace App\Accounts\Commands\ReleaseAccountRemoval;

use App\Accounts\Contracts\AccountStarts;
use App\Bus\Contracts\CommandHandler;
use App\Models\Accounts\Account;

final readonly class ReleaseAccountRemovalHandler implements CommandHandler
{
    public function __construct(
        private AccountStarts $starts,
    ) {}

    public function handle(ReleaseAccountRemovalCommand $command): bool
    {
        $account = Account::findLockedForJournal($command->accountId);

        if (! $account->cleanup_pending || $account->cleanup_released) {
            return false;
        }

        $identity = $account->recordIdentity;

        if (! $this->starts->counts([$identity])->isEmpty()) {
            return false;
        }

        $account->releaseCleanup();

        return true;
    }
}
