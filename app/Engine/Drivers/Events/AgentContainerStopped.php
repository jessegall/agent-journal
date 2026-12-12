<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Events;

/**
 * The container of an agent was stopped and removed, with everything that ran in it.
 */
final readonly class AgentContainerStopped implements AgentContainerEvent
{
    public function __construct(public string $actorId) {}
}
