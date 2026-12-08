<?php

declare(strict_types=1);

namespace Tests\Fixtures\Projects;

use App\Agents\Models\Agent;
use App\Projects\Contracts\AgentProjectService as AgentProjects;
use App\Projects\Dtos\ProjectOwner;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\ExistingAgentResolver;

/**
 * Agent projects for a test whose agents are ids with no agent row: such an agent works in the local project, and an
 * agent with a row works in its own.
 */
final readonly class LocalAgentProjectSource implements AgentProjects
{
    public function __construct(private string $localProjectId) {}

    public function projectOf(string $agentId): ProjectOwner
    {
        return AgentResolver::option($agentId)->resolve()->map(fn (Agent $agent) => $agent->projectOwner())
            ->getOrCall(fn () => ProjectOwner::forProject($this->localProjectId));
    }

    public function projectsOf(array $agentIds): array
    {
        $agents = ExistingAgentResolver::of($agentIds)->resolve();
        $owners = $agents->mapWithKeys(static fn (Agent $agent) => [$agent->id => $agent->projectOwner()])->all();
        $local = ProjectOwner::forProject($this->localProjectId);

        return array_replace(array_fill_keys($agentIds, $local), $owners);
    }
}
