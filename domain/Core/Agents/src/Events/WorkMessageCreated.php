<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use Domain\Core\Agents\Enums\WorkMessageType;

/**
 * An agent and its child agent, the agent the event names, wrote each other.
 */
final readonly class WorkMessageCreated implements AgentEvent
{
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
        public string $workMessageId,
        public string $parentActorId,
        public string $subject,
        public WorkMessageType $type,
    ) {}
}
