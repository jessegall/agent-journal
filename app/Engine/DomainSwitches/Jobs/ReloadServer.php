<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches\Jobs;

use App\Engine\Bus\Contracts\Job;
use Illuminate\Contracts\Console\Kernel;

/**
 * Restarts the queue workers and reloads the app's workers, so each runs with the domains as they are switched now.
 */
final readonly class ReloadServer implements Job
{
    /**
     * Has the queue workers restart after their current job, and the app server reload its workers once the response
     * of the switch is sent, so the reload never waits on the request that asked for it.
     */
    public function handle(Kernel $artisan): void
    {
        $artisan->call('queue:restart');

        defer(static fn (): int => $artisan->call('octane:reload'));
    }
}
