<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StopIdleDrivers;

use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Commands\StopSessionDriver\StopSessionDriverCommand;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use Illuminate\Support\Collection;

/**
 * Stops the kept driver of each session in the next batch whose driver idled to its deadline.
 */
#[Atomic]
final readonly class StopIdleDriversHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('driver'), Scoped(AgentSessionResolver::IDLE_DRIVER_BATCH)]
        private AgentSessionResolver $sessions,

    ) {}

    /**
     * @return Generator<int, StopSessionDriverCommand, mixed, void>
     */
    public function handle(StopIdleDriversCommand $command): Generator
    {
        foreach ($this->sessions->resolve() as $session) {
            $driver = $session->driver;

            if ($driver === null) {
                continue;
            }

            $deadline = $driver->idle_due_at;

            if ($deadline === null) {
                continue;
            }

            yield new StopSessionDriverCommand($session->id, $driver->generation, $deadline->toIso8601String());
        }
    }
}
