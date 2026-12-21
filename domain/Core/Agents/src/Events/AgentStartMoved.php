<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * The start of an agent went on to another step, finished or failed.
 */
final readonly class AgentStartMoved implements AgentStartEvent
{
    public function __construct(
        public string $startId,
        public string $actorId,
        public string $inboxId,
    ) {}
}
