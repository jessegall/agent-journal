<?php

declare(strict_types=1);

namespace App\Sessions\Commands\MarkSessionDriverReady;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Jobs\StopIdleDriver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * Marks the session's starting generation ready; a generation that is no longer the session's changes nothing.
 */
final readonly class MarkSessionDriverReadyHandler implements CommandHandler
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
     * @return Generator<int, StopIdleDriver, mixed, void>
     */
    public function handle(MarkSessionDriverReadyCommand $command): Generator
    {
        $session = $this->session->resolve();

        $driver = $session->startingDriverIn($command->generation);

        if ($driver->isEmpty()) {
            return;
        }

        $ready = $driver->get();

        $ready->markReady($command->resumeId);

        $deadline = $ready->idle_due_at;

        if ($deadline !== null) {
            yield StopIdleDriver::atDeadlineOf($ready->asResource(), $deadline);
        }
    }
}
