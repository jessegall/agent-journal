<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

/**
 * Someone who acts: a user or an agent, named by its id.
 */
interface Actor
{
    /**
     * The id that names the actor in every table that records it.
     */
    public function actorId(): string;

    /**
     * The name the actor goes by.
     */
    public function name(): string;
}
