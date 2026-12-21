<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * An agent began to start for an inbox.
 */
final readonly class AgentStartCreated implements AgentStartEvent
{
    public function __construct(
        public string $startId,
        public string $actorId,
        public string $inboxId,
    ) {}
}
