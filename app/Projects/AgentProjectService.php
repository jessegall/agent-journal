<?php

declare(strict_types=1);

namespace App\Projects;

use App\Agents\Models\Agent;
use App\Projects\Contracts\AgentProjectService as AgentProjectServiceContract;
use App\Projects\Dtos\ProjectOwner;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * The project owner of each agent, read from the agent's own row.
 */
final readonly class AgentProjectService implements AgentProjectServiceContract
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentResolver $agent,

    ) {}

    public function projectOf(string $agentId): ProjectOwner
    {
        return AgentResolver::one($agentId)->resolve()->projectOwner();
    }

    public function projectsOf(array $ids): array
    {
        return $this->agent->projectOwnersFor($ids)->resolve();
    }
}
