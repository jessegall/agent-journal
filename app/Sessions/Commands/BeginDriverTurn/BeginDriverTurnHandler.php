<?php

declare(strict_types=1);

namespace App\Sessions\Commands\BeginDriverTurn;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Exceptions\DriverNotReady;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;

/**
 * Binds the turn to the ready generation before its prompt is written, so the same turn is never written twice.
 */
final readonly class BeginDriverTurnHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('driver')]
        private AgentSessionResolver $session,

    ) {}

    /**
     * @throws DriverNotReady when the generation is not ready for a turn
     */
    public function handle(BeginDriverTurnCommand $command): void
    {
        $session = $this->session->resolve();

        $driver = $session->readyDriverIn($command->generation);

        if ($driver->isEmpty()) {
            throw DriverNotReady::for($command->sessionId, $command->generation);
        }

        if ($session->isLeaving()) {
            throw DriverNotReady::for($command->sessionId, $command->generation);
        }

        $driver->get()->beginTurn($command->turnId);
    }
}
