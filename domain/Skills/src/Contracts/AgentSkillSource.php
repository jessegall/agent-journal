<?php

declare(strict_types=1);

namespace Domain\Skills\Contracts;

/**
 * A part of the journal that has an agent read skills beside those every agent reads.
 */
interface AgentSkillSource
{
    /**
     * The ids of the skills the agent has to read.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function skillIdsOf(string $actorId): array;
}
