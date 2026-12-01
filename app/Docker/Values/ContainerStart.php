<?php

declare(strict_types=1);

namespace App\Docker\Values;

/**
 * What a new container is started from: its image, the name it runs under, the command it runs, its environment and
 * the extra host names it resolves.
 */
final readonly class ContainerStart
{
    /**
     * @param  list<string>  $command
     * @param  array<string, string>  $environment
     * @param  array<string, string>  $hosts  each host name with the address it resolves to
     */
    public function __construct(
        public string $image,
        public string $name,
        public array $command,
        public array $environment = [],
        public array $hosts = [],
    ) {}
}
