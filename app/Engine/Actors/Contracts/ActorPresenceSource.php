<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

/**
 * Gives the actors other than users that can still be written to.
 */
interface ActorPresenceSource
{
    /**
     * Those of the actors that are neither deleted nor cleaned up.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function presentAmong(array $actorIds): array;
}
