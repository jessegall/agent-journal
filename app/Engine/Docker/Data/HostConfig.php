<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use App\Engine\Docker\Dtos\ContainerStart;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use App\Engine\Docker\Data\MountConfig;

/**
 * How Docker hosts a container it creates: its init process, the extra host names it resolves and its mounts.
 *
 * @deprecated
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
        #[MapOutputName('NanoCpus')]
        public readonly int|Optional $nanoCpus,
        #[MapOutputName('Memory')]
        public readonly int|Optional $memoryBytes,
    ) {}

    /**
     * Docker's init runs first in the container, so a stop reaches the command and its ended children are reaped.
     */
    public static function fromStart(ContainerStart $start): self
    {
        $config = [
            'hasInit' => true,
            'extraHosts' => $start->hostEntries(),
            'mounts' => $start->mounts,
        ];

        if ($start->limit !== null) {
            $config['nanoCpus'] = $start->limit->nanoCpus;
            $config['memoryBytes'] = $start->limit->memoryBytes;
        }

        return self::from($config);
    }
}
