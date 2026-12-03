<?php

declare(strict_types=1);

namespace App\Docker\Concerns;

/**
 * An image's Dockerfile name and its build context, both read from the path its dockerfile() gives.
 *
 * @phpstan-require-implements \App\Docker\Contracts\DockerImage
 */
trait NamesItsDockerfile
{
    abstract public function dockerfile(): string;

    public function dockerfileName(): string
    {
        return basename($this->dockerfile());
    }

    public function contextFolder(): string
    {
        return dirname($this->dockerfile());
    }
}
