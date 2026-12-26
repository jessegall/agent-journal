<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * A parent gave its journal child agent, the agent the event names, work: the brief, the first message of their inbox.
 */
final readonly class AgentAssigned implements AgentEvent
{
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
        public string $parentActorId,
        public string $inboxId,
        public string $briefId,
        public int $briefNumber,
    ) {}
}
