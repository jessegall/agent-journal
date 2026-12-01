<?php

declare(strict_types=1);

namespace App\Docker\Values;

use App\Docker\Contracts\DockerImage;

/**
 * An image built from a Dockerfile on disk, whose folder is the build's context.
 */
final readonly class DockerfileImage implements DockerImage
{
    public function __construct(
        private string $name,
        private string $dockerfile,
    ) {}

    public function name(): string
    {
        return $this->name;
    }

    public function dockerfile(): string
    {
        return $this->dockerfile;
    }
}
