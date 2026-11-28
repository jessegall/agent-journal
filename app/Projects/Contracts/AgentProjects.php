<?php

declare(strict_types=1);

namespace App\Projects\Contracts;

use App\Exceptions\ModelMissing;

/**
 * The project each agent belongs to, read from its own row.
 */
interface AgentProjects
{
    /**
     * The id of the project the agent belongs to.
     *
     * @throws ModelMissing when there is no such agent
     */
    public function projectIdOf(string $agentId): string;

    /**
     * The project of each agent, by agent id, read in one query; an agent with no row is left out.
     *
     * @param  list<string>  $agentIds
     * @return array<string, string>
     */
    public function projectIdsOf(array $agentIds): array;
}
