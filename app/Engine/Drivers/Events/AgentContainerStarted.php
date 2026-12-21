<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Events;

/**
 * The container of an agent was made and runs, so its driver can start in it.
 */
final readonly class AgentContainerStarted implements AgentContainerEvent
{
    public function __construct(public string $actorId) {}
}
