<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

/**
 * A type of actor, such as an agent or a user: what a script runs for and what a command may be run by.
 */
interface ActorType
{
    /**
     * The key of the type, such as Agent.
     */
    public static function key(): string;

    /**
     * Whether the actor is of this type.
     */
    public function includes(Actor $actor): bool;
}
