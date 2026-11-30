<?php

declare(strict_types=1);

namespace App\Projects\Contracts;

use App\Exceptions\ModelMissing;
use App\Values\ProjectOwner;

/**
 * The project owner of each agent, read from its own row.
 */
interface AgentProjects
{
    /**
     * The owner of the agent's records, Global if it has no project.
     *
     * @throws ModelMissing when there is no such agent
     */
    public function projectOf(string $agentId): ProjectOwner;

    /**
     * The project owner of each agent, by agent id, read in one query; an agent with no row is left out.
     *
     * @param  list<string>  $agentIds
     * @return array<string, ProjectOwner>
     */
    public function projectsOf(array $agentIds): array;
}
