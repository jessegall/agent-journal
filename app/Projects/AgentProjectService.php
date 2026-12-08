<?php

declare(strict_types=1);

namespace App\Projects;

use App\Agents\Models\Agent;
use App\Projects\Contracts\AgentProjectService as AgentProjectServiceContract;
use App\Projects\Dtos\ProjectOwner;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\ExistingAgentResolver;

/**
 * The project owner of each agent, read from the agent's own row.
 */
final readonly class AgentProjectService implements AgentProjectServiceContract
{
    public function projectOf(string $agentId): ProjectOwner
    {
        return AgentResolver::one($agentId)->resolve()->projectOwner();
    }

    public function projectsOf(array $ids): array
    {
        $agents = ExistingAgentResolver::of($ids)->resolve();

        return $agents->mapWithKeys(static fn (Agent $agent) => [$agent->id => $agent->projectOwner()])->all();
    }
}
