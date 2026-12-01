<?php

declare(strict_types=1);

namespace App\Docker\Values;

/**
 * What a new container is started from: its image and the name it runs under.
 */
final readonly class ContainerStart
{
    public function __construct(
        public string $image,
        public string $name,
    ) {}
}
