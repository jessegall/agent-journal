<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\AgentProjectEvent;

/**
 * An agent works in another of its granted projects from now on, in the workspace that grant names.
 */
final readonly class AgentWorkspaceSelected implements AgentProjectEvent
{
    public function __construct(
        public string $agentId,
        public string $projectId,
        public string $grantId,
    ) {}
}
