<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\StartSessionDriver;

use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Exceptions\DriverNotReady;
use App\Deprecated\Sessions\Models\SessionDriver;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Sessions\Commands\StartSessionDriver\StartSessionDriverCommand;

/**
 * Starts the generation on the session's driver, making the driver when the session has none yet; while an earlier
 * generation's container is not yet confirmed gone, no new one starts.
 *
 * @deprecated
 */
final readonly class StartSessionDriverHandler implements CommandHandler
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
     * @throws DriverNotReady while the earlier generation is still stopping
     */
    public function handle(StartSessionDriverCommand $command): SessionDriver
    {
        $session = $this->session->byId($command->sessionId)->resolve();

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
