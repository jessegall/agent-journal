<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

/**
 * What a domain keeps for an actor alone, which goes to its heir when it leaves.
 */
interface ActorBelongingsSource
{
    /**
     * What each of the actors has, such as "2 chats", by the id of the actor; an actor that has nothing is left out.
     *
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    public function belongingsOf(array $actorIds): array;
}
