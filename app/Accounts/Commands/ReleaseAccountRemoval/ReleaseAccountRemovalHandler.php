<?php

declare(strict_types=1);

namespace App\Accounts\Commands\ReleaseAccountRemoval;

use App\Accounts\Commands\CancelAccountStarts\CancelAccountStartsCommand;
use App\Accounts\Commands\PauseAccountStarts\PauseAccountStartsCommand;
use App\Accounts\Contracts\AccountStarts;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Models\Accounts\Account;
use Generator;

#[AtomicChildren('The uses are held and cancelled before the release reads what is left of them.')]
final readonly class ReleaseAccountRemovalHandler implements CommandHandler
{
    public function __construct(
        private AccountStarts $starts,
    ) {}

    /**
     * @return Generator<int, PauseAccountStartsCommand|CancelAccountStartsCommand, mixed, bool>
     */
    public function handle(ReleaseAccountRemovalCommand $command): Generator
    {
        $account = Account::findLockedForJournal($command->accountId);

        if (! $account->cleanup_pending || $account->cleanup_released) {
            return false;
        }

        $identity = $account->recordIdentity;

        yield new PauseAccountStartsCommand($identity);

        yield new CancelAccountStartsCommand($identity);

        if (! $this->starts->counts([$identity])->isEmpty()) {
            return false;
        }

        $account->releaseCleanup();

        return true;
    }
}
