<?php

declare(strict_types=1);

namespace App\Engine\Projects\Contracts;

/**
 * Answers whether an actor's agent may reach a project's own Docker; the journal denies when no domain allows it.
 */
interface DockerAccess
{
    /**
     * Whether the actor's agent may use the project's Docker.
     */
    public function allowsDocker(string $actorId): bool;
}
