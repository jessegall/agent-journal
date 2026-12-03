<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Sessions\Events\SessionEvent;

/**
 * The agent has a new selection for its next start.
 */
final readonly class AgentStartChoiceMade implements SessionEvent
{
    public function __construct(public string $agentId) {}
}
