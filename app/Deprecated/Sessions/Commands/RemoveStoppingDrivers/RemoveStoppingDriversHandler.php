<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\RemoveStoppingDrivers;

use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Drivers\AgentContainerService;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Models\SessionDriver;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Collection;
use App\Deprecated\Sessions\Commands\RemoveStoppingDrivers\RemoveStoppingDriversCommand;

/**
 * Removes the container of each driver in the next batch told to stop whose removal is due, and completes its stop
 * once Docker confirms the container gone; when Docker cannot be reached or refuses, the stop stays on record and is
 * tried again later.
 *
 * @deprecated
 */
final readonly class RemoveStoppingDriversHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('driver')]
        private AgentSessionResolver $sessions,

        // ----------[ Dependencies ]----------

        private AgentContainerService $containers,

    ) {}

    public function handle(RemoveStoppingDriversCommand $command): void
    {
        foreach ($this->sessions->stoppingDriverBatch()->resolve() as $session) {
            $driver = $session->driver;

            if ($driver !== null) {
                $this->remove($driver);
            }
        }
    }

    /**
     * Removes the driver's container and completes its stop, or puts the removal off when Docker fails.
     */
    private function remove(SessionDriver $driver): void
    {
        try {
            $this->containers->removeKept($driver->session_id, $driver->generation);
        } catch (HttpClientException) {
            $driver->deferRemoval();

            return;
        }

        $driver->confirmRemoved();
    }
}
