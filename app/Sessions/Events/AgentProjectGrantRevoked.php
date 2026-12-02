<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Sessions\Contracts\AgentProjectEvent;

/**
 * An agent's grant to a project was taken back.
 */
final readonly class AgentProjectGrantRevoked implements AgentProjectEvent
{
    public function __construct(
        public string $grantId,
        public string $agentId,
        public string $projectId,
    ) {}
}
