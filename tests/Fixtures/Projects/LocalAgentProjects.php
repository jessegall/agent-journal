<?php

declare(strict_types=1);

namespace Tests\Fixtures\Projects;

use App\Models\Agents\Agent;
use App\Projects\Contracts\AgentProjectService as AgentProjects;
use App\Projects\Data\ProjectOwner;
use Tests\Support\TestProjects;

/**
 * Agent projects for a test whose agents are ids with no agent row: such an agent works in the local project, and an
 * agent with a row works in its own.
 */
final class LocalAgentProjects implements AgentProjects
{
    public function projectOf(string $agentId): ProjectOwner
    {
        return Agent::findWithId($agentId)->map(fn (Agent $agent) => $agent->projectOwner())
            ->getOrCall(fn () => ProjectOwner::ofProject(TestProjects::local()->id));
    }

    public function projectsOf(array $agentIds): array
    {
        $owners = Agent::resolveProjectOwnersOf($agentIds);
        $local = ProjectOwner::ofProject(TestProjects::local()->id);

        return array_replace(array_fill_keys($agentIds, $local), $owners);
    }
}
