<?php

declare(strict_types=1);

namespace App\Accounts\Commands\ReleaseAccountRemoval;

use App\Accounts\Commands\CancelAccountUses\CancelAccountUsesCommand;
use App\Accounts\Commands\HoldAccountUses\HoldAccountUsesCommand;
use App\Accounts\Contracts\AccountUses;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Models\Accounts\Account;
use Generator;

#[AtomicChildren('The uses are held and cancelled before the release reads what is left of them.')]
final readonly class ReleaseAccountRemovalHandler implements CommandHandler
{
    public function __construct(
        private AccountUses $uses,
    ) {}

    /**
     * @return Generator<int, HoldAccountUsesCommand|CancelAccountUsesCommand, mixed, bool>
     */
    public function handle(ReleaseAccountRemovalCommand $command): Generator
    {
        $account = Account::findLockedForJournal($command->accountId);

        if (! $account->cleanup_pending || $account->cleanup_released) {
            return false;
        }

        $identity = $account->recordIdentity;

        yield new HoldAccountUsesCommand($identity);

        yield new CancelAccountUsesCommand($identity);

        if (! $this->uses->counts([$identity])->isEmpty()) {
            return false;
        }

        $account->releaseCleanup();

        return true;
    }
}
