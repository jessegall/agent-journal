<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

use App\Engine\Options\Option;

/**
 * A source of the actors a domain keeps, such as those of its agents.
 */
interface ActorSource
{
    /**
     * The actor with the id; none when the source has no such actor.
     *
     * @param  string  $id
     * @return Option<Actor>
     */
    public function find(string $id): Option;
}
