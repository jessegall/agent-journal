<?php

declare(strict_types=1);

namespace App\Sessions\Commands\FinishDriverTurn;

use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Enums\TurnEnd;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;

/**
 * Settles the turn the generation runs: the driver waits for its next turn, and the turn exits, fails, or is marked
 * with an unknown outcome, as it ended; a turn the generation does not run changes nothing.
 */
#[Atomic]
final readonly class FinishDriverTurnHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('driver')]
        private AgentSessionResolver $session,

    ) {}

    public function handle(FinishDriverTurnCommand $command): void
    {
        $session = $this->session->resolve();

        $driver = $session->driverRunning($command->generation, $command->turnId);

        if ($driver->isEmpty()) {
            return;
        }

        $driver->get()->finishTurn();

        $turn = $session->turnOf($command->turnId);

        if ($turn->isDefined()) {
            $this->settle($turn->get(), $command->end);
        }
    }

    private function settle(SessionTurn $turn, TurnEnd $end): void
    {
        match ($end) {
            TurnEnd::Completed => $turn->exit(),
            TurnEnd::Failed => $turn->fail(),
            TurnEnd::Unknown => $turn->markOutcomeUnknown(),
        };
    }
}
