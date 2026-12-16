<?php

declare(strict_types=1);

namespace App\Engine\Projects\Contracts;

/**
 * A domain that says whether an actor's agent may reach a project's own Docker.
 */
interface DockerAccessProvider
{
    /**
     * The class that answers whether an agent may use a project's Docker.
     *
     * @return class-string<DockerAccess>
     */
    public function dockerAccess(): string;
}
