<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\MarkSessionDriverReady;

use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Jobs\StopIdleDriver;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Sessions\Commands\MarkSessionDriverReady\MarkSessionDriverReadyCommand;

/**
 * Marks the session's starting generation ready; a generation that is no longer the session's changes nothing.
 *
 * @deprecated
 */
final readonly class MarkSessionDriverReadyHandler implements CommandHandler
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
     * @return Generator<int, StopIdleDriver, mixed, void>
     */
    public function handle(MarkSessionDriverReadyCommand $command): Generator
    {
        $session = $this->session->byId($command->sessionId)->resolve();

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
