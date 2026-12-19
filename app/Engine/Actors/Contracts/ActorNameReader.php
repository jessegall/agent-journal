<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

/**
 * Reads the names actors show under.
 */
interface ActorNameReader
{
    /**
     * The names of the actors that exist, by actor id.
     *
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    public function namesOf(array $actorIds): array;

    /**
     * The name of the actor, or its id when it does not exist.
     */
    public function nameOf(string $actorId): string;
}
