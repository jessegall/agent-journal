<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

/**
 * Tells which agents work below an actor, and which were started by another agent.
 */
interface SubagentSource
{
    /**
     * The actor ids of every agent below the actor, at any depth.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function actorIdsBelow(string $actorId): array;

    /**
     * Which of the actors are agents another agent started.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function subagentsAmong(array $actorIds): array;
}
