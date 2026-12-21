<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * An agent and its subagent, the agent the event names, wrote each other.
 */
final readonly class SubagentMessageCreated implements AgentEvent
{
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
        public string $subagentMessageId,
        public string $parentActorId,
        public string $subject,
    ) {}
}
