<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

/**
 * Tells which agents work below an actor, and which were started by another agent.
 */
interface StartedAgentSource
{
    /**
     * The actor ids of every agent below the actor, at any depth.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function actorIdsBelow(string $actorId): array;

    /**
     * The actor ids of every agent above the actor, up to the one no agent started.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function actorIdsAbove(string $actorId): array;

    /**
     * Which of the actors are agents another agent started.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function startedAmong(array $actorIds): array;
}
