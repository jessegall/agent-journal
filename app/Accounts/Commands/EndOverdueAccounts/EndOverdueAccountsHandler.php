<?php

declare(strict_types=1);

namespace App\Accounts\Commands\EndOverdueAccounts;

use App\Accounts\Commands\ExpireSignInAttempt\ExpireSignInAttemptCommand;
use App\Accounts\Commands\ReleaseAccountRemoval\ReleaseAccountRemovalCommand;
use App\Accounts\Commands\ReleaseSignInAgain\ReleaseSignInAgainCommand;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Models\Accounts\Account;
use App\Models\Accounts\SignInAttempt;
use Carbon\CarbonImmutable;
use Generator;

/**
 * Ends each overdue sign-in through the same expiry the deadline job runs, so a sweep and a late job never disagree.
 */
#[AtomicChildren('Each expiry and release commits with the reconciliation that found it.')]
final readonly class EndOverdueAccountsHandler implements CommandHandler
{
    private const int BATCH = 100;

    /**
     * @return Generator<int, ExpireSignInAttemptCommand|ReleaseSignInAgainCommand|ReleaseAccountRemovalCommand, bool,
     *     int>
     */
    public function handle(EndOverdueAccountsCommand $command): Generator
    {
        $expired = 0;

        foreach (SignInAttempt::resolveExpiredLiveIds(CarbonImmutable::now(), self::BATCH) as $attemptId) {
            $expired += (yield new ExpireSignInAttemptCommand($attemptId)) ? 1 : 0;
        }

        foreach (SignInAttempt::resolveWaitingForStartsIds(self::BATCH) as $attemptId) {
            yield new ReleaseSignInAgainCommand($attemptId);
        }

        foreach (Account::resolveWaitingForCleanupIds(self::BATCH) as $accountId) {
            yield new ReleaseAccountRemovalCommand($accountId);
        }

        return $expired;
    }
}
