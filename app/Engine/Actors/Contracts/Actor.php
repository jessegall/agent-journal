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
    public function getKey(): string;

    /**
     * The actor's name as people read it.
     */
    public function name(): string;
}
