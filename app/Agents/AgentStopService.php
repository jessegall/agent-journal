<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Drivers\DriverService;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Commands\EndAgentSession\EndAgentSessionCommand;
use App\Sessions\Jobs\StopDepartingSession;
use App\Sessions\SessionDriverLock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Collection;

/**
 * Stops the driver of a session that was asked to leave and settles the session.
 */
final readonly class AgentStopService
{
    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(AgentSessionResolver::DEPARTING_BATCH)]
        private AgentSessionResolver $sessions,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,
        private JournalCommandDispatcher $commands,
        private Dispatcher $jobs,
        private SessionDriverLock $locks,

    ) {}

    public function finish(string $sessionId): void
    {
        $this->locks->within($sessionId, fn () => $this->stopDriver($sessionId));
    }

    public function queueDeparting(): void
    {
        foreach ($this->sessions->resolve() as $session) {
            $this->jobs->dispatch(new StopDepartingSession($session->id));
        }
    }

    private function stopDriver(string $sessionId): void
    {
        $session = AgentSessionResolver::one($sessionId)->resolve();

        if (! $session->isDeparting()) {
            return;
        }

        $this->drivers->get($session->driver_key)->stop($session);

        $this->commands->run(new EndAgentSessionCommand($sessionId));
    }
}
