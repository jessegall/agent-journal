<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Jobs;

use App\Deprecated\Bus\Contracts\JournalCommandDispatcher;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Commands\EndAgentSession\EndAgentSessionCommand;
use App\Deprecated\Sessions\SessionDriverLock;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Stops the driver after departure commits and settles the same session.
 *
 * @deprecated
 */
final class StopDepartingSession implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(public readonly string $sessionId) {}

    public function handle(SessionDriverLock $locks, DriverService $drivers, JournalCommandDispatcher $commands): void
    {
        $locks->within($this->sessionId, fn () => $this->stopDriver($drivers, $commands));
    }

    /**
     * Stops the driver of a session still departing, then ends the session.
     */
    private function stopDriver(DriverService $drivers, JournalCommandDispatcher $commands): void
    {
        $session = AgentSessionResolver::one($this->sessionId)->resolve();

        if (! $session->isDeparting()) {
            return;
        }

        $drivers->get($session->driver_key)->stop($session);

        $commands->run('end agent session', new EndAgentSessionCommand($this->sessionId));
    }
}
