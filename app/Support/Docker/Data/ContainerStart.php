<?php

declare(strict_types=1);

namespace App\Support\Docker\Data;

use Spatie\LaravelData\Dto;

/**
 * What a new container is started from: its image, the name it runs under, the command it runs, its environment, the
 * extra host names it resolves and what is mounted into it.
 */
final class ContainerStart extends Dto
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
        public readonly string $image,
        public readonly string $name,
        public readonly array $command,
        public readonly array $environment = [],
        public readonly array $hosts = [],
        public readonly array $mounts = [],
        public readonly array $labels = [],
        public readonly string|null $workingFolder = null,
    ) {}
}
