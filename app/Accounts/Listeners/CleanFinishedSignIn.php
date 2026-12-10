<?php

declare(strict_types=1);

namespace App\Accounts\Listeners;

use App\Accounts\Events\SignInAttemptChanged;
use App\Accounts\Jobs\CleanSignIn;
use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\TransactionResultListener;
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
