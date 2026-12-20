<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

use Illuminate\Support\Collection;

/**
 * Reads the names actors show under.
 */
interface ActorNameReader
{
    /**
     * The names of the actors that exist, by actor id; an id may be given more than once.
     *
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    public function namesOf(array $actorIds): array;

    /**
     * The names of the actors the records belong to, by actor id; the id itself for an actor that does not exist.
     *
     * @param  Collection<array-key, covariant object>  $records
     * @return array<string, string>
     */
    public function namesOfOwners(Collection $records): array;

    /**
     * The name of the actor, or its id when it does not exist.
     */
    public function nameOf(string $actorId): string;
}
