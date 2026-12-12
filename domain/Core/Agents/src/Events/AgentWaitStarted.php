<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * An agent declared that it waits for one of its running commands.
 */
final readonly class AgentWaitStarted implements AgentWaitEvent
{
    public function __construct(
        public string $actorId,
        public string $segmentId,
        public string $command,
        public string $title,
    ) {}
}
