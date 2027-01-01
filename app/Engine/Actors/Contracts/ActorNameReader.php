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
     * The names that stand in the text after an at sign, whoever they belong to.
     *
     * @param  string  $text
     * @return list<string>
     */
    public function mentionedIn(string $text): array;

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

    /**
     * A name for a screen for every asked actor id, with a word for an actor that was deleted.
     *
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    public function namesOrGone(array $actorIds): array;

    /**
     * A name for a screen for every actor the records belong to, by actor id.
     *
     * @param  Collection<array-key, covariant object>  $records
     * @return array<string, string>
     */
    public function namesOfOwnersOrGone(Collection $records): array;

    /**
     * The name of the actor for a screen, with a word for an actor that was deleted.
     */
    public function nameOrGone(string $actorId): string;
}
