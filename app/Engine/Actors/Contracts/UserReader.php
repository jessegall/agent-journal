<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

/**
 * Reads which actors are users of the journal.
 */
interface UserReader
{
    /**
     * Every user, by name.
     *
     * @return list<Actor>
     */
    public function all(): array;

    /**
     * The users among the actors with these ids.
     *
     * @param  list<string>  $actorIds
     * @return list<Actor>
     */
    public function among(array $actorIds): array;

    /**
     * The ids of every user.
     *
     * @return list<string>
     */
    public function ids(): array;
}
