<?php

declare(strict_types=1);

namespace App\Docker\Values;

/**
 * What a new container is started from: its image, the name it runs under, the command it runs, its environment, the
 * extra host names it resolves and what is mounted into it.
 */
final readonly class ContainerStart
{
    /**
     * @param  list<string>  $command
     * @param  array<string, string>  $environment
     * @param  array<string, string>  $hosts  each host name with the address it resolves to
     * @param  list<Mount>  $mounts
     * @param  array<string, string>  $labels  what the container is for, so it can be found by it again
     * @param  string|null  $workingFolder  where the command starts, or the image's own when none is given
     */
    public function __construct(
        public string $image,
        public string $name,
        public array $command,
        public array $environment = [],
        public array $hosts = [],
        public array $mounts = [],
        public array $labels = [],
        public string|null $workingFolder = null,
    ) {}
}
