<?php

declare(strict_types=1);

namespace App\Sessions\Commands\RemoveStoppingDrivers;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\AgentContainerService;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Models\SessionDriver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Collection;

/**
 * Removes the container of each driver in the next batch told to stop whose removal is due, and completes its stop
 * once Docker confirms the container gone; when Docker cannot be reached or refuses, the stop stays on record and is
 * tried again later.
 */
final readonly class RemoveStoppingDriversHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('driver'), Scoped(AgentSessionResolver::STOPPING_DRIVER_BATCH)]
        private AgentSessionResolver $sessions,

        // ----------[ Dependencies ]----------

        private AgentContainerService $containers,

    ) {}

    public function handle(RemoveStoppingDriversCommand $command): void
    {
        foreach ($this->sessions->resolve() as $session) {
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
