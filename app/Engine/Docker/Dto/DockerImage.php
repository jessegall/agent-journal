<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Contracts;
use Override;

/**
 * An image built from a Dockerfile on disk, whose folder is the build's context.
 */
final class DockerImage extends JournalDto implements Contracts\DockerImage
{
    public function __construct(
        private readonly string $name,
        private readonly string $dockerfile,
    ) {}

    #[Override]
    public function name(): string
    {
        return $this->name;
    }

    #[Override]
    public function dockerfile(): string
    {
        return $this->dockerfile;
    }

    #[Override]
    public function dockerfileName(): string
    {
        return basename($this->dockerfile);
    }

    #[Override]
    public function contextFolder(): string
    {
        return dirname($this->dockerfile);
    }
}
