<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StopSessionDriver;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Models\SessionDriver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;

/**
 * Marks the session's generation stopped; a generation that is no longer the session's or already stopped changes
 * nothing, and neither
 * does a stop for an idle deadline that a turn, a later deadline or the clock has not reached.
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

        $driver = $session->runningDriverIn($command->generation);

        if ($driver->isEmpty()) {
            return;
        }

        if ($this->keepsIdling($driver->get(), $command)) {
            return;
        }

        $driver->get()->stop();
    }

    /**
     * Whether an idle stop finds its driver still in use: a turn since, a later deadline or a deadline not yet come.
     */
    private function keepsIdling(SessionDriver $driver, StopSessionDriverCommand $command): bool
    {
        if ($command->idleDeadline === null) {
            return false;
        }

        $now = CarbonImmutable::now();

        return ! $driver->isIdlePast($command->generation, $command->idleDeadline, $now);
    }
}
