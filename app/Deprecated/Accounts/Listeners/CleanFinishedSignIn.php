<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Listeners;

use App\Deprecated\Accounts\Events\SignInAttemptChanged;
use App\Deprecated\Accounts\Jobs\CleanSignIn;
use App\Deprecated\Bus\Attributes\Listeners\InCommandTransaction;
use App\Deprecated\Bus\Contracts\TransactionResultListener;
use Generator;

/**
 * Queues the clean-up of a sign-in once it is no longer live: it completed, failed, was cancelled or ran out of time;
 * it runs inside the change, so the clean-up is queued only once that change commits.
 *
 * @deprecated
 */
#[InCommandTransaction]
final readonly class CleanFinishedSignIn implements TransactionResultListener
{
    /**
     * @return Generator<int, CleanSignIn, mixed, void>
     */
    public function handle(SignInAttemptChanged $event): Generator
    {
        if ($event->status->isLive()) {
            return;
        }

        yield new CleanSignIn($event->attemptId);
    }
}
