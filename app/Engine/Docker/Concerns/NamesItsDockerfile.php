<?php

declare(strict_types=1);

namespace App\Engine\Docker\Concerns;

use App\Engine\Docker\Contracts\DockerImage;

/**
 * An image's Dockerfile name and its build context, both read from the path its dockerfile() gives.
 *
 * @phpstan-require-implements DockerImage
 */
trait NamesItsDockerfile
{
    /**
     * The path of the Dockerfile.
     */
    abstract public function dockerfile(): string;

    /**
     * The file name of the Dockerfile.
     */
    public function dockerfileName(): string
    {
        return basename($this->dockerfile());
    }

    /**
     * The folder the image is built from, which holds the Dockerfile.
     */
    public function contextFolder(): string
    {
        return dirname($this->dockerfile());
    }
}
