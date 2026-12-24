<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

/**
 * Tells which agents work below an actor.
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
}
