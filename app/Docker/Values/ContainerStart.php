<?php

declare(strict_types=1);

namespace App\Docker\Values;

/**
 * What a new container is started from: its image, the name it runs under and the command it runs.
 */
final readonly class ContainerStart
{
    /**
     * @param  list<string>  $command
     */
    public function __construct(
        public string $image,
        public string $name,
        public array $command,
    ) {}
}
