<?php

declare(strict_types=1);

namespace App\Projects\Contracts;

use App\Projects\Dtos\ProjectOwner;
use App\Projects\Exceptions\ModelMissing;

/**
 * The project owner of each agent, read from its own row.
 */
interface AgentProjectService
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
     * @param  list<string>  $ids
     * @return array<string, ProjectOwner>
     */
    public function projectsOf(array $ids): array;
}
