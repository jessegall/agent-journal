<?php

declare(strict_types=1);

namespace App\Projects\Contracts;

use App\Projects\Values\ProjectWorkspace;
use PhpOption\Option;

/**
 * The identity and chosen workspace that a session freezes when an agent starts.
 */
interface AgentPlacement
{
    /**
     * The agent that owns the workspace.
     */
    public function actorId(): string;

    /**
     * The workspace chosen for the next start, if the agent has a project.
     *
     * @return Option<ProjectWorkspace>
     */
    public function currentWorkspace(): Option;
}
