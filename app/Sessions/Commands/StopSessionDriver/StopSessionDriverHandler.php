<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StopSessionDriver;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;

/**
 * Marks the session's generation stopped; a generation that is no longer the session's changes nothing.
 */
final readonly class StopSessionDriverHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('driver')]
        private AgentSessionResolver $session,

    ) {}

    public function handle(StopSessionDriverCommand $command): void
    {
        $session = $this->session->resolve();

        $driver = $session->driverIn($command->generation);

        if ($driver->isEmpty()) {
            return;
        }

        $driver->get()->stop();
    }
}
