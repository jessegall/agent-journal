<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Agents\AgentProjectCompletion;
use App\Contracts\Events\Listener;
use App\Events\Sessions\AgentSessionExitConfirmed;

/**
 * Applies an agent's waiting access changes once the host proved its session no longer runs, never on an end the
 * journal only inferred.
 */
final readonly class ApplyProjectChangeOnExitConfirmed implements Listener
{
    public function __construct(private AgentProjectCompletion $changes) {}

    public function handle(AgentSessionExitConfirmed $event): void
    {
        $this->changes->afterSession($event->sessionId);
    }
}
