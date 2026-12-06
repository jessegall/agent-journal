<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Drivers\DriverService;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Commands\FinishSessionStop\FinishSessionStopCommand;
use App\Sessions\Jobs\StopDepartingSession;
use App\Sessions\SessionDriverLock;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Records a session's departure and reconciles the driver's stop after commit.
 */
final readonly class AgentStopService
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,
        private JournalCommandDispatcher $commands,
        private Dispatcher $jobs,
        private SessionDriverLock $locks,

    ) {}

    public function stop(AgentSession $session): void
    {
        $session->requestDeparture(CarbonImmutable::now());
        $this->jobs->dispatch(new StopDepartingSession($session->id));
    }

    public function finish(string $sessionId): void
    {
        $this->locks->within($sessionId, fn () => $this->stopDriver($sessionId));
    }

    public function queueDeparting(): void
    {
        foreach ($this->session->departingIds()->resolve() as $sessionId) {
            $this->jobs->dispatch(new StopDepartingSession($sessionId));
        }
    }

    private function stopDriver(string $sessionId): void
    {
        $session = $this->session->one($sessionId)->resolve();

        if (! $session->isDeparting()) {
            return;
        }

        $this->drivers->get($session->driver_key)->stop($session);

        $this->commands->runAsJournal(
            CommandEntry::DriverWorker,
            'finish session stop',
            new FinishSessionStopCommand($sessionId),
        );
    }
}
