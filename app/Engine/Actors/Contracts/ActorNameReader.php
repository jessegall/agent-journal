<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

/**
 * Reads the names actors show under, from every source of names.
 */
interface ActorNameReader
{
    /**
     * The names of the actors any source has, by actor id.
     *
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    public function namesOf(array $actorIds): array;

    /**
     * The name of the actor, or its id when no source has its name.
     */
    public function nameOf(string $actorId): string;
}
