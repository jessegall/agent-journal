<?php

declare(strict_types=1);

namespace App\Support\Docker\Data;

use App\Support\Docker\Contracts\DockerImage;
use Spatie\LaravelData\Dto;

/**
 * An image built from a Dockerfile on disk, whose folder is the build's context.
 */
final class DockerfileImage extends Dto implements DockerImage
{
    public function __construct(
        private readonly string $name,
        private readonly string $dockerfile,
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
