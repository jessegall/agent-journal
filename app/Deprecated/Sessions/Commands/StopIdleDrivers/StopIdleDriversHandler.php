<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\StopIdleDrivers;

use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Commands\StopSessionDriver\StopSessionDriverCommand;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Support\Collection;
use App\Deprecated\Sessions\Commands\StopIdleDrivers\StopIdleDriversCommand;

/**
 * Stops the kept driver of each session in the next batch whose driver idled to its deadline.
 *
 * @deprecated
 */
#[Atomic]
final readonly class StopIdleDriversHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('driver')]
        private AgentSessionResolver $sessions,

    ) {}

    /**
     * @return Generator<int, StopSessionDriverCommand, mixed, void>
     */
    public function handle(StopIdleDriversCommand $command): Generator
    {
        foreach ($this->sessions->idleDriverBatch()->resolve() as $session) {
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
