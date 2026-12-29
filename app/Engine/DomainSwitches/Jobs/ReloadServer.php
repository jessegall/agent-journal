<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches\Jobs;

use App\Engine\Bus\Contracts\Job;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Process\Factory;

/**
 * Restarts the queue workers and the signal listener and reloads the app's workers, so each runs with the domains as they
 * are switched now. A turn needs none of it: each starts in a process of its own, and one at work goes on as it began.
 */
final readonly class ReloadServer implements Job
{
    /**
     * Reloads the app server and then announces it, from a process of its own, which nothing waits for: the server first
     * lets each worker end its request, so a worker that waits for the reload itself would hang them all.
     */
    private const string RELOAD_COMMAND = '(php artisan octane:reload && php artisan journal:announce-domains) '
        .'> /dev/null 2>&1 &';

    /**
     * Has the queue workers restart after their current job and the signal listener after its current signals, and the
     * app server reload its workers once the response of the switch is sent, so the reload never waits on the request
     * that caused it.
     */
    public function handle(Kernel $artisan, Factory $processes): void
    {
        $artisan->call('queue:restart');

        $reload = $processes->newPendingProcess()->path(base_path());

        defer(static fn (): mixed => $reload->run(self::RELOAD_COMMAND));
    }
}
