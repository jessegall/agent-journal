<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StartSessionDriver;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Exceptions\DriverNotReady;
use App\Sessions\Models\SessionDriver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;

/**
 * Starts the generation on the session's driver, making the driver when the session has none yet; while an earlier
 * generation's container is not yet confirmed gone, no new one starts.
 */
final readonly class StartSessionDriverHandler implements CommandHandler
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
     * @throws DriverNotReady while the earlier generation is still stopping
     */
    public function handle(StartSessionDriverCommand $command): SessionDriver
    {
        $session = $this->session->resolve();

        $driver = $session->driver;

        if ($driver === null) {
            return $session->createSessionDriver($command->generation);
        }

        if ($driver->isStopping()) {
            throw DriverNotReady::for($command->sessionId, $driver->generation);
        }

        $driver->startGeneration($command->generation);

        return $driver;
    }
}
