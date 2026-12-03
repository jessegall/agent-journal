<?php

declare(strict_types=1);

namespace App\Agents\Events;

/**
 * The agent has a new selection for its next start.
 */
final readonly class AgentStartChoiceMade implements AgentEvent
{
    public function __construct(public string $agentId) {}
}
