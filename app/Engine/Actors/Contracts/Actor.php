<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

/**
 * Someone who acts: a user or an agent, named by its key.
 */
interface Actor
{
    /**
     * The key that names the actor in every table that records it.
     */
    public function getKey(): string;
}
