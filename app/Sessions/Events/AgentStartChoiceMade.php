<?php

declare(strict_types=1);

namespace App\Sessions\Events;

/**
 * The agent has a new selection for its next start.
 */
final readonly class AgentStartChoiceMade implements SessionEvent
{
    public function __construct(public string $agentId) {}
}
