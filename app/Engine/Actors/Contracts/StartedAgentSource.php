<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

use Illuminate\Database\Query\Builder;

/**
 * Gives the agents that work below or above an actor.
 */
interface StartedAgentSource
{
    /**
     * The actor ids of every agent below the actor, at any depth, for a caller that puts them in many queries.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function actorIdsBelow(string $actorId): array;

    /**
     * A query for the actor ids of every agent below the actor, at any depth, which the database answers itself.
     *
     * @param  string  $actorId
     * @return Builder
     */
    public function queryBelow(string $actorId): Builder;

    /**
     * The actor ids of every agent above the actor, up to the one no agent started.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function actorIdsAbove(string $actorId): array;
}
