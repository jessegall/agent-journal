<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Agents\Drivers\Enums\RetryOutcome;
use App\Attributes\Listeners\InCommandTransaction;
use App\Contracts\Events\Listener;
use App\Events\Sessions\DriverRequestApplied;
use App\Models\Drivers\DriverRequest;
use App\Models\Drivers\RetryAttempt;

/**
 * Records success of the waiting retry that made the applied attempt; a series already settled, such as gave_up,
 * stays as it is.
 */
#[InCommandTransaction]
final readonly class SettleAppliedRequestRetry implements Listener
{
    public function handle(DriverRequestApplied $fact): void
    {
        $request = DriverRequest::query()->whereKey($fact->requestId)->sole();
        $attempt = RetryAttempt::findForVersion($request);

        if ($attempt !== null) {
            $attempt->settle(RetryOutcome::Succeeded);
        }
    }
}
