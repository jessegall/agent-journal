<?php

declare(strict_types=1);

namespace Tests\Fixtures\Projects;

use App\Projects\Contracts\AgentProjectService as AgentProjects;
use App\Projects\Dtos\ProjectOwner;

/**
 * The agent projects of the journal, keeping the id of each agent whose project the selection was pinned to.
 */
final class AskedAgentProjects implements AgentProjects
{
    /**
     * @var list<string>
     */
    public array $askedAgentIds = [];

    public function __construct(private readonly AgentProjects $agents) {}

    public function projectOf(string $agentId): ProjectOwner
    {
        $this->askedAgentIds[] = $agentId;

        return $this->agents->projectOf($agentId);
    }

    public function projectsOf(array $agentIds): array
    {
        $this->askedAgentIds = [...$this->askedAgentIds, ...$agentIds];

        return $this->agents->projectsOf($agentIds);
    }
}
