<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Enums\ProjectAccess;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectGrant;
use App\Projects\Values\NoProject;
use App\Projects\Values\ProjectWorkspace;

/**
 * Makes an agent and gives it its workspace: the agent row, a writable grant of the workspace's project and that
 * grant as the one it works in, or no project at all.
 */
final readonly class AgentCreation
{
    public static function create(string $name, string $profileKey, ProjectWorkspace|NoProject $workspace): Agent
    {
        $agent = Agent::create($name, $profileKey);

        if ($workspace instanceof ProjectWorkspace) {
            $agent->workIn(AgentProjectGrant::create($agent, $workspace, ProjectAccess::Writable));
        }

        return $agent;
    }

    /**
     * Moves the agent to the workspace under a writable grant of its project.
     */
    public static function assign(Agent $agent, ProjectWorkspace $workspace): void
    {
        $agent->assignWorkspace(AgentProjectGrant::create($agent, $workspace, ProjectAccess::Writable));
    }
}
