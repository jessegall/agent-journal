<?php

declare(strict_types=1);

namespace App\Engine\Projects\Contracts;

/**
 * A domain that runs a project folder's own Docker.
 */
interface ProjectDockerProvider
{
    /**
     * The class that runs a project folder's own Docker.
     *
     * @return class-string<ProjectDocker>
     */
    public function projectDocker(): string;
}
