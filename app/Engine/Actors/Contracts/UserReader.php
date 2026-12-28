<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

use App\Engine\Options\None;
use App\Engine\Options\Option;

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
     * @param  Option<int>  $limit  when given, the most users to read, first by id
     * @return list<Actor>
     */
    public function among(array $actorIds, Option $limit = new None()): array;

    /**
     * The ids of every user.
     *
     * @return list<string>
     */
    public function ids(): array;
}
