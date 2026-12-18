<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

/**
 * An agent's session was forgotten, so its next turn on the driver begins a new one.
 */
final readonly class AgentSessionForgotten implements AgentSessionEvent
{
    public function __construct(
        public string $sessionId,
        public string $actorId,
    ) {}
}
