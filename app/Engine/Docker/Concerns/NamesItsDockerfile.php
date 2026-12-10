<?php

declare(strict_types=1);

namespace App\Engine\Docker\Concerns;

use App\Engine\Docker\Contracts\DockerImage;

/**
 * An image's Dockerfile name and its build context, both read from the path its dockerfile() gives.
 *
 * @phpstan-require-implements DockerImage
 *
 * @deprecated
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
