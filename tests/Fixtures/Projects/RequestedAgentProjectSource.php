<?php

declare(strict_types=1);

namespace Tests\Fixtures\Projects;

use App\Projects\Contracts\AgentProjectService as AgentProjects;
use App\Projects\Dtos\ProjectOwner;

/**
 * The agent projects of the journal, keeping the id of each agent whose project the selection was pinned to.
 */
final class RequestedAgentProjectSource implements AgentProjects
{
    /**
     * @var list<string>
     */
    public array $requestedAgentIds = [];

    public function __construct(private readonly AgentProjects $agents) {}

    public function projectOf(string $agentId): ProjectOwner
    {
        $this->requestedAgentIds[] = $agentId;

        return $this->agents->projectOf($agentId);
    }

    public function projectsOf(array $agentIds): array
    {
        $this->requestedAgentIds = [...$this->requestedAgentIds, ...$agentIds];

        return $this->agents->projectsOf($agentIds);
    }
}
