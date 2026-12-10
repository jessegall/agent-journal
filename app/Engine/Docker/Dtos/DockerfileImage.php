<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dtos;

use App\Engine\Docker\Concerns\NamesItsDockerfile;
use App\Engine\Docker\Contracts\DockerImage;
use Spatie\LaravelData\Dto;

/**
 * An image built from a Dockerfile on disk, whose folder is the build's context.
 *
 * @deprecated
 */
final class DockerfileImage extends Dto implements DockerImage
{
    use NamesItsDockerfile;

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
