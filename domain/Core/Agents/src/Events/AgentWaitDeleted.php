<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * An agent stopped waiting: the command it waited for ended, or a new turn began.
 */
final readonly class AgentWaitDeleted implements AgentWaitEvent
{
    public function __construct(public string $actorId) {}
}
