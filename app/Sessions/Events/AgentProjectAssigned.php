<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Sessions\Contracts\AgentProjectEvent;

/**
 * The agent works in another project now, whose folder in a start's container is the one named.
 */
final readonly class AgentProjectAssigned implements AgentProjectEvent
{
    public function __construct(
        public string $agentId,
        public string $projectId,
        public string $earlierOwnerKey,
        public string $containerFolder,
    ) {}
}
