<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\BeginDriverTurn;

use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Exceptions\DriverNotReady;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Sessions\Commands\BeginDriverTurn\BeginDriverTurnCommand;

/**
 * Binds the turn to the ready generation before its prompt is written, so the same turn is never written twice.
 *
 * @deprecated
 */
final readonly class BeginDriverTurnHandler implements CommandHandler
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
     * @throws DriverNotReady when the generation is not ready for a turn
     */
    public function handle(BeginDriverTurnCommand $command): void
    {
        $session = $this->session->byId($command->sessionId)->resolve();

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
