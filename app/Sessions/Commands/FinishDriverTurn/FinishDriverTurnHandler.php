<?php

declare(strict_types=1);

namespace App\Sessions\Commands\FinishDriverTurn;

use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;

/**
 * Settles the turn the generation runs: the driver waits for its next turn, and the turn exits, or fails when the
 * provider did not complete it; a turn the generation does not run changes nothing.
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
            $this->settle($turn->get(), $command->isCompleted);
        }
    }

    private function settle(SessionTurn $turn, bool $isCompleted): void
    {
        if ($isCompleted) {
            $turn->exit();

            return;
        }

        $turn->fail();
    }
}
