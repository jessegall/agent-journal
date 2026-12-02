<?php

declare(strict_types=1);

namespace App\Events\Sessions;

use App\Sessions\Contracts\AgentProjectEvent;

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
