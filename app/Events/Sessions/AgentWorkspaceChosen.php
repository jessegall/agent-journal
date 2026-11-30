<?php

declare(strict_types=1);

namespace App\Events\Sessions;

use App\Projects\Values\ProjectWorkspace;
use App\Sessions\Contracts\AgentProjectEvent;

/**
 * An agent was made or moved to work in this workspace, so it is granted the workspace's project and works there.
 */
final readonly class AgentWorkspaceChosen implements AgentProjectEvent
{
    public function __construct(public string $agentId, public ProjectWorkspace $workspace) {}
}
