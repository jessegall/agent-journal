<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * Work that was held for an agent no longer waits for it, such as a task that went to another agent.
 */
final readonly class AgentNoticeWithdrawn implements AgentNoticeEvent
{
    public function __construct(public string $actorId, public string $source) {}
}
