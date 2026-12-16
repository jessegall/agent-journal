<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use App\Engine\Data\JournalData;
use App\Engine\Docker\Dto\ContainerStart;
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
     * The device a rootless Docker daemon makes its network through.
     */
    private const array TUN_DEVICE = [
        'PathOnHost' => '/dev/net/tun',
        'PathInContainer' => '/dev/net/tun',
        'CgroupPermissions' => 'rwm',
    ];

    /**
     * The protections a rootless Docker daemon lifts inside its own user namespace to make its containers; with them it
     * also gets its /proc without masked or read-only paths, as it mounts a fresh one for each container it starts.
     */
    private const array DOCKER_DAEMON_SECURITY = [
        'seccomp=unconfined',
        'apparmor=unconfined',
    ];

    /**
     * A log of at most one file of one megabyte, for a container whose output is only read once.
     */
    private const array BOUNDED_LOG = [
        'Type' => 'json-file',
        'Config' => [
            'max-size' => '1m',
            'max-file' => '1',
        ],
    ];

    /**
     * @param  bool  $hasInit
     * @param  list<string>  $extraHosts  each as name:address
     * @param  list<MountConfigData>  $mounts
     * @param  int|Optional  $nanoCpus
     * @param  int|Optional  $memoryBytes
     * @param  string|Optional  $networkMode
     * @param  array{Type: string, Config: array<string, string>}|Optional  $logConfig
     * @param  list<array{PathOnHost: string, PathInContainer: string, CgroupPermissions: string}>|Optional  $devices
     * @param  list<string>|Optional  $securityOptions
     * @param  list<string>|Optional  $groups
     * @param  list<string>|Optional  $maskedPaths
     * @param  list<string>|Optional  $readOnlyPaths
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
        #[MapOutputName('LogConfig')]
        public readonly array|Optional $logConfig = new Optional(),
        #[MapOutputName('Devices')]
        public readonly array|Optional $devices = new Optional(),
        #[MapOutputName('SecurityOpt')]
        public readonly array|Optional $securityOptions = new Optional(),
        #[MapOutputName('GroupAdd')]
        public readonly array|Optional $groups = new Optional(),
        #[MapOutputName('MaskedPaths')]
        public readonly array|Optional $maskedPaths = new Optional(),
        #[MapOutputName('ReadonlyPaths')]
        public readonly array|Optional $readOnlyPaths = new Optional(),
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

        if ($start->hasBoundedLogs) {
            $config['logConfig'] = self::BOUNDED_LOG;
        }

        if ($start->runsDocker) {
            $config['devices'] = [
                self::TUN_DEVICE,
            ];

            $config['securityOptions'] = self::DOCKER_DAEMON_SECURITY;
            $config['maskedPaths'] = [];
            $config['readOnlyPaths'] = [];
        }

        if ($start->networkOf !== null) {
            $config['networkMode'] = "container:{$start->networkOf}";
        }

        if ($start->groups !== []) {
            $config['groups'] = $start->groups;
        }

        return self::from($config);
    }
}
