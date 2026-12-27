<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

/**
 * An agent's session was forgotten because its conversation was nowhere any more, so its next turn begins a new one.
 */
final readonly class AgentSessionLost implements AgentSessionEvent
{
    public function __construct(
        public string $sessionId,
        public string $actorId,
    ) {}
}
