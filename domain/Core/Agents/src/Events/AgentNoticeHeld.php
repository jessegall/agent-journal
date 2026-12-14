<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * Work waits for an agent that runs in a place of its own, to be sent to its program at its next hook.
 */
final readonly class AgentNoticeHeld implements AgentNoticeEvent
{
    public function __construct(
        public string $actorId,
        public string $source,
        public string $text,
    ) {}
}
