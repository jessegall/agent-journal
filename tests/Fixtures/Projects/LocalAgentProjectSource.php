<?php

declare(strict_types=1);

namespace Tests\Fixtures\Projects;

use App\Resolvers\Agents\AgentResolver;
use App\Agents\Models\Agent;
use App\Projects\Contracts\AgentProjectService as AgentProjects;
use App\Projects\Dtos\ProjectOwner;
use Tests\Support\TestProjectFactory;

/**
 * Agent projects for a test whose agents are ids with no agent row: such an agent works in the local project, and an
 * agent with a row works in its own.
 */
final class LocalAgentProjectSource implements AgentProjects
{
    public function projectOf(string $agentId): ProjectOwner
    {
        return AgentResolver::optionalById($agentId)->resolve()->map(fn (Agent $agent) => $agent->projectOwner())
            ->getOrCall(fn () => ProjectOwner::ofProject(TestProjectFactory::local()->id));
    }

    public function projectsOf(array $agentIds): array
    {
        $owners = AgentResolver::projectOwnersFor($agentIds)->resolve();
        $local = ProjectOwner::ofProject(TestProjectFactory::local()->id);

        return array_replace(array_fill_keys($agentIds, $local), $owners);
    }
}
