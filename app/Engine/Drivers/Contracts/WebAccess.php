<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

/**
 * Says whether an actor's agent opens web pages with its driver's own tools; without an answer every agent does.
 */
interface WebAccess
{
    /**
     * Whether the actor's agent opens web pages.
     */
    public function allowsWeb(string $actorId): bool;
}
