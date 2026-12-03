<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A message that waited for an agent was delivered: the reply the agent received held every one of its lines.
 */
final readonly class PendingAgentMessageDelivered implements AgentEvent
{
    use DefersUntilCommit;

    public function __construct(public string $messageId, public string $agentId) {}
}
