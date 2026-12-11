<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

/**
 * A source of the names of some actors, such as the users who sign in or a domain's agents.
 */
interface ActorNameSource
{
    /**
     * The names of the actors this source has, by actor id; an actor it has no name for is left out.
     *
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    public function namesOf(array $actorIds): array;
}
