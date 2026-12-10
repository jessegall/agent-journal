<?php

declare(strict_types=1);

namespace App\Agents\Events;

/**
 * A message that waited for an agent was delivered: the reply the agent received held every one of its lines.
 *
 * @deprecated
 */
final readonly class PendingAgentMessageDelivered implements AgentEvent
{
    public function __construct(public string $messageId, public string $agentId) {}
}
