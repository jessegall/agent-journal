<?php

declare(strict_types=1);

namespace App\Accounts\Commands\ReleaseSignInAgain;

use App\Accounts\Commands\CancelAccountStarts\CancelAccountStartsCommand;
use App\Accounts\Commands\PauseAccountStarts\PauseAccountStartsCommand;
use App\Accounts\Contracts\AccountStarts;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Models\Accounts\Account;
use App\Models\Accounts\SignInAttempt;
use App\Support\RecordIdentity;
use Generator;

#[AtomicChildren('The uses are held and cancelled before the release reads what is left of them.')]
final readonly class ReleaseSignInAgainHandler implements CommandHandler
{
    public function __construct(
        private AccountStarts $starts,
    ) {}

    /**
     * @return Generator<int, PauseAccountStartsCommand|CancelAccountStartsCommand, mixed, bool>
     */
    public function handle(ReleaseSignInAgainCommand $command): Generator
    {
        $attempt = SignInAttempt::findLockedForJournal($command->attemptId);

        if (! $attempt->isLive() || ! $attempt->waits_for_uses || $attempt->account_id === null) {
            return false;
        }

        $account = new RecordIdentity(Account::linkType(), $attempt->account_id);

        yield new PauseAccountStartsCommand($account);

        yield new CancelAccountStartsCommand($account);

        if (! $this->starts->counts([$account])->isEmpty()) {
            return false;
        }

        $attempt->releaseForHost();

        return true;
    }
}
