<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

/**
 * Says whether an actor's agent may use a project's own Docker; without an answer nobody may.
 */
interface DockerAccess
{
    /**
     * Whether the actor's agent may use the project's Docker.
     */
    public function allowsDocker(string $actorId): bool;
}
