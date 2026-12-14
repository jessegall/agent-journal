<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use App\Engine\Data\JournalData;
use App\Engine\Docker\Dtos\ContainerStart;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Optional;

/**
 * How Docker hosts a container it creates: its init process, the extra host names it resolves and its mounts.
 */
final class HostConfigData extends JournalData
{
    /**
     * The network mode of a container that reaches no network at all.
     */
    private const string NO_NETWORK = 'none';

    /**
     * @param  bool  $hasInit
     * @param  list<string>  $extraHosts  each as name:address
     * @param  list<MountConfigData>  $mounts
     * @param  int|Optional  $nanoCpus
     * @param  int|Optional  $memoryBytes
     * @param  string|Optional  $networkMode
     */
    public function __construct(
        #[MapOutputName('Init')]
        public readonly bool $hasInit,
        #[MapOutputName('ExtraHosts')]
        public readonly array $extraHosts,
        #[MapOutputName('Mounts'), DataCollectionOf(MountConfigData::class)]
        public readonly array $mounts,
        #[MapOutputName('NanoCpus')]
        public readonly int|Optional $nanoCpus,
        #[MapOutputName('Memory')]
        public readonly int|Optional $memoryBytes,
        #[MapOutputName('NetworkMode')]
        public readonly string|Optional $networkMode = new Optional(),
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

        if ($start->isOffline) {
            $config['networkMode'] = self::NO_NETWORK;
        }

        return self::from($config);
    }
}
