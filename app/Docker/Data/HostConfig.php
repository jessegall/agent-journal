<?php

declare(strict_types=1);

namespace App\Docker\Data;

use App\Docker\Dtos\ContainerStart;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;

/**
 * How Docker hosts a container it creates: its init process, the extra host names it resolves and its mounts.
 */
final class HostConfig extends Data
{
    /**
     * @param  list<string>  $extraHosts  each as name:address
     * @param  list<MountConfig>  $mounts
     */
    public function __construct(
        #[MapOutputName('Init')]
        public readonly bool $hasInit,
        #[MapOutputName('ExtraHosts')]
        public readonly array $extraHosts,
        #[MapOutputName('Mounts'), DataCollectionOf(MountConfig::class)]
        public readonly array $mounts,
    ) {}

    /**
     * Docker's init runs first in the container, so a stop reaches the command and its ended children are reaped.
     */
    public static function fromStart(ContainerStart $start): self
    {
        $mounts = array_map(MountConfig::fromMount(...), $start->mounts);

        return new self(true, $start->hostEntries(), $mounts);
    }
}
