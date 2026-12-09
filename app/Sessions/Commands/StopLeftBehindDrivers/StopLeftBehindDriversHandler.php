<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StopLeftBehindDrivers;

use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\AgentContainerService;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Commands\FinishDriverTurn\FinishDriverTurnCommand;
use App\Sessions\Commands\StopSessionDriver\StopSessionDriverCommand;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use Illuminate\Support\Collection;

/**
 * Fails the turn each left-behind driver ran, stops the driver and removes its container.
 */
#[Atomic]
final readonly class StopLeftBehindDriversHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(AgentSessionResolver::WITH_RUNNING_DRIVER)]
        private AgentSessionResolver $sessions,

        // ----------[ Dependencies ]----------

        private AgentContainerService $containers,

    ) {}

    /**
     * @return Generator<int, FinishDriverTurnCommand|StopSessionDriverCommand, mixed, void>
     */
    public function handle(StopLeftBehindDriversCommand $command): Generator
    {
        foreach ($this->sessions->resolve() as $session) {
            $driver = $session->getSessionDriver();

            if ($driver->active_turn_id !== null) {
                yield new FinishDriverTurnCommand($session->id, $driver->active_turn_id, $driver->generation, false);
            }

            yield new StopSessionDriverCommand($session->id, $driver->generation);

            $this->containers->removeKept($session->id, $driver->generation);
        }
    }
}
