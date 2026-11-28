<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Contracts\Events\Listener;
use App\Events\Sessions\RetryAttemptScheduled;
use App\Jobs\ContinueAgentWhenDue;
use App\Models\Drivers\RetryAttempt;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Pushes the job that runs a scheduled retry once its time has come, after the retry's unit committed; a push that
 * fails is reported, and the sweep runs the row when it is due.
 */
final readonly class QueueDueRetry implements Listener
{
    public function __construct(private Dispatcher $jobs) {}

    public function handle(RetryAttemptScheduled $fact): void
    {
        $attempt = RetryAttempt::query()->findOrFail($fact->retryAttemptId);

        $this->jobs->dispatch(new ContinueAgentWhenDue($attempt->id)->delay($attempt->retry_at));
    }
}
