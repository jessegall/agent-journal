<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Agents\Drivers\Enums\RetryOutcome;
use App\Attributes\Listeners\InCommandTransaction;
use App\Contracts\Events\Listener;
use App\Events\Sessions\AgentRuntimeClosed;
use App\Models\Drivers\RetryAttempt;

/**
 * A runtime that closed has nothing left to retry: each of its pending retries is cancelled in the same transaction.
 */
#[InCommandTransaction]
final readonly class CancelRetriesOfClosedRuntime implements Listener
{
    private const string RETRY_ENDED_WITH_RUNTIME = 'The runtime ended.';

    public function handle(AgentRuntimeClosed $closed): void
    {
        foreach (RetryAttempt::findPendingOfRuntime($closed->runtimeId) as $retry) {
            $retry->settle(RetryOutcome::Cancelled, self::RETRY_ENDED_WITH_RUNTIME);
        }
    }
}
