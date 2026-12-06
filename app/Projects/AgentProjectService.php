<?php

declare(strict_types=1);

namespace App\Projects;

use App\Agents\Models\Agent;
use App\Projects\Contracts\AgentProjectService as AgentProjectServiceContract;
use App\Projects\Dtos\ProjectOwner;
use App\Resolvers\Agents\AgentResolver;

/**
 * The project owner of each agent, read from the agent's own row.
 */
final readonly class AgentProjectService implements AgentProjectServiceContract
{
    public function projectOf(string $agentId): ProjectOwner
    {
        return AgentResolver::oneById($agentId)->resolve()->projectOwner();
    }

    public function projectsOf(array $ids): array
    {
        return AgentResolver::projectOwnersOf($ids)->resolve();
    }
}
