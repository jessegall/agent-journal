<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

use App\Engine\Options\Option;

/**
 * Reads an actor by its id: the actor of a user or of an agent.
 */
interface ActorResolver
{
    /**
     * The actor of the id; refused when no actor has it.
     */
    public function actorOf(string $id): Actor;

    /**
     * The actor of the id; none when no actor has it.
     *
     * @param  string  $id
     * @return Option<Actor>
     */
    public function findActor(string $id): Option;
}
