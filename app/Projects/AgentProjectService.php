<?php

declare(strict_types=1);

namespace App\Projects;

use App\Models\Agents\Agent;
use App\Projects\Contracts\AgentProjects;
use App\Values\ProjectOwner;

/**
 * The project owner of each agent, read from the agent's own row.
 */
final readonly class AgentProjectService implements AgentProjects
{
    public function projectOf(string $agentId): ProjectOwner
    {
        return Agent::resolveProjectOwnerOf($agentId);
    }

    public function projectsOf(array $agentIds): array
    {
        return Agent::resolveProjectOwnersOf($agentIds);
    }
}
