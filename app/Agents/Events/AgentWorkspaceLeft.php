<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\AgentProjectEvent;

/**
 * An agent no longer works in the project, which was removed: it starts with no project from now on.
 */
final readonly class AgentWorkspaceLeft implements AgentProjectEvent
{
    public function __construct(
        public string $agentId,
        public string $projectId,
    ) {}
}
