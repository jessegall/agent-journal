<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Enums\AgentPlace;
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
    public static function create(
        string $name,
        string $profileKey,
        ProjectWorkspace|NoProject $workspace,
        ProjectAccess $access = ProjectAccess::Writable,
        AgentPlace $place = AgentPlace::Container,
    ): Agent {
        $agent = Agent::create($name, $profileKey, $place);

        if ($workspace instanceof ProjectWorkspace) {
            $agent->workIn(AgentProjectGrant::create($agent, $workspace, $access));
        }

        return $agent;
    }

    /**
     * Grants the agent the workspace's project with this access, or changes the grant it holds there. An agent with no
     * project works in it from then on; one that works in it takes the grant's new workspace; any other keeps its own.
     */
    public static function grant(Agent $agent, ProjectWorkspace $workspace, ProjectAccess $access): void
    {
        $grant = AgentProjectGrant::create($agent, $workspace, $access);

        if ($agent->current_grant_id === null) {
            $agent->assignWorkspace($grant);

            return;
        }

        if ($agent->current_grant_id === $grant->id) {
            $agent->workIn($grant);
        }
    }
}
