<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\FinishDriverTurn;

use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Data\TurnFailure;
use App\Deprecated\Sessions\Jobs\StopIdleDriver;
use App\Deprecated\Sessions\Models\SessionDriver;
use App\Deprecated\Sessions\Models\SessionTurn;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Sessions\Commands\FinishDriverTurn\FinishDriverTurnCommand;

/**
 * Settles the turn the generation runs: the driver waits for its next turn, and the turn exits, fails, or is marked
 * with an unknown outcome, as it ended; a turn the generation does not run changes nothing.
 *
 * @deprecated
 */
#[Atomic]
final readonly class FinishDriverTurnHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('driver')]
        private AgentSessionResolver $session,

    ) {}

    /**
     * @return Generator<int, StopIdleDriver, mixed, void>
     */
    public function handle(FinishDriverTurnCommand $command): Generator
    {
        $session = $this->session->byId($command->sessionId)->resolve();

        $driver = $session->driverRunning($command->generation, $command->turnId);

        if ($driver->isEmpty()) {
            return;
        }

        $idling = $driver->get();

        $this->finish($session, $idling, $command);

        if ($idling->idle_due_at !== null) {
            yield StopIdleDriver::atDeadlineOf($idling->asResource(), $idling->idle_due_at);
        }
    }

    /**
     * Lets the driver wait for its next turn and ends the command's turn of the session as it went, when the session
     * has that turn.
     */
    private function finish(AgentSession $session, SessionDriver $driver, FinishDriverTurnCommand $command): void
    {
        $driver->finishTurn();

        $turn = $session->turnOf($command->turnId);

        if ($turn->isDefined()) {
            $this->settle($turn->get(), $command->failure);
        }
    }

    private function settle(SessionTurn $turn, TurnFailure|null $failure = null): void
    {
        if ($failure === null) {
            $turn->exit();

            return;
        }

        $turn->fail($failure);
    }
}
