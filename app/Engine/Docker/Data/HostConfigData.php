<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use App\Engine\Data\JournalData;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Enums\ContainerPurpose;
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
    private const array DOCKER_DAEMON_SECURITY = ['seccomp=unconfined', 'apparmor=unconfined'];

    /**
     * The protection that keeps a program from gaining rights its user does not have.
     */
    private const array NO_NEW_RIGHTS = ['no-new-privileges'];

    /**
     * The only folder an isolated container writes to, in memory and gone with it.
     */
    private const array SCRATCH = ['/tmp' => 'rw,noexec,nosuid,nodev,size=256m'];

    /**
     * The most megabytes one file of a container's log holds, when the start asks for nothing tighter.
     */
    private const int LOG_MEGABYTE_LIMIT = 10;

    /**
     * The most files of a container's log, of which the newest stay.
     */
    private const int LOG_FILE_LIMIT = 3;

    /**
     * The most processes an isolated container runs at once.
     */
    private const int ISOLATED_PROCESS_LIMIT = 256;

    /**
     * @param  bool  $hasInit
     * @param  list<string>  $extraHosts  each as name:address
     * @param  list<MountConfigData>  $mounts
     * @param  int|Optional  $nanoCpus
     * @param  int|Optional  $cpuShares
     * @param  int|Optional  $memoryBytes
     * @param  array{Type: string, Config: array<string, string>}  $logConfig
     * @param  string|Optional  $networkMode
     * @param  list<array{PathOnHost: string, PathInContainer: string, CgroupPermissions: string}>|Optional  $devices
     * @param  list<string>|Optional  $securityOptions
     * @param  list<string>|Optional  $groups
     * @param  list<string>|Optional  $maskedPaths
     * @param  list<string>|Optional  $readOnlyPaths
     * @param  bool|Optional  $isRootReadOnly
     * @param  array<string, string>|Optional  $memoryFolders  the mount options of each folder kept in memory
     * @param  int|Optional  $processLimit
     * @param  list<string>|Optional  $droppedCapabilities
     * @param  array<string, string>|Optional  $annotations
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
        #[MapOutputName('LogConfig')]
        public readonly array $logConfig,
        #[MapOutputName('MemorySwap')]
        public readonly int|Optional $memorySwapBytes = new Optional(),
        #[MapOutputName('CpuShares')]
        public readonly int|Optional $cpuShares = new Optional(),
        #[MapOutputName('NetworkMode')]
        public readonly string|Optional $networkMode = new Optional(),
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
        #[MapOutputName('ReadonlyRootfs')]
        public readonly bool|Optional $isRootReadOnly = new Optional(),
        #[MapOutputName('Tmpfs')]
        public readonly array|Optional $memoryFolders = new Optional(),
        #[MapOutputName('PidsLimit')]
        public readonly int|Optional $processLimit = new Optional(),
        #[MapOutputName('CapDrop')]
        public readonly array|Optional $droppedCapabilities = new Optional(),
        #[MapOutputName('Annotations')]
        public readonly array|Optional $annotations = new Optional(),
    ) {}

    /**
     * Docker's init runs first in the container, so a stop reaches the command and its ended children are reaped.
     */
    public static function fromStart(ContainerStart $start): self
    {
        return self::from([
            'hasInit' => true,
            'extraHosts' => $start->hostEntries(),
            'mounts' => $start->mounts,
            'groups' => $start->groups === [] ? Optional::create() : $start->groups,
            'annotations' => $start->annotations === [] ? Optional::create() : $start->annotations,
            'logConfig' => self::logOf($start),
            ...self::limitsOf($start),
            ...self::networkOf($start),
            ...self::agentRightsOf($start),
            ...self::daemonAccessOf($start),
            ...self::scratchOf($start),
            ...self::isolationOf($start),
        ]);
    }

    /**
     * The log Docker keeps of the container: one small file for one whose output is only read once, and the cap of
     * every container for any other.
     *
     * @param  ContainerStart  $start
     * @return array{Type: string, Config: array<string, string>}
     */
    private static function logOf(ContainerStart $start): array
    {
        $megabytes = $start->hasBoundedLogs ? $start->logMegabytesLimit : self::LOG_MEGABYTE_LIMIT;
        $files = $start->hasBoundedLogs ? 1 : self::LOG_FILE_LIMIT;

        $config = [
            'max-size' => "{$megabytes}m",
            'max-file' => (string) $files,
        ];

        return [
            'Type' => 'json-file',
            'Config' => $config,
        ];
    }

    /**
     * How much of the processors and the memory the container may use; nothing without a limit.
     *
     * @param  ContainerStart  $start
     * @return array<string, int>
     */
    private static function limitsOf(ContainerStart $start): array
    {
        if ($start->limit->isEmpty()) {
            return [];
        }

        $limits = [
            'nanoCpus' => $start->limit->get()->nanoCpus,
            'memoryBytes' => $start->limit->get()->memoryBytes,
        ];

        // An isolated container gets no swap beside its memory, which Docker would otherwise give it.
        if ($start->isIsolated) {
            $limits['memorySwapBytes'] = $start->limit->get()->memoryBytes;
        }

        foreach ($start->limit->get()->cpuShares as $shares) {
            $limits['cpuShares'] = $shares;
        }

        return $limits;
    }

    /**
     * The network the container is in: that of another container, none at all, or Docker's own choice.
     *
     * @param  ContainerStart  $start
     * @return array<string, string>
     */
    private static function networkOf(ContainerStart $start): array
    {
        if ($start->networkOf->isDefined()) {
            return ['networkMode' => "container:{$start->networkOf->get()}"];
        }

        if ($start->isOffline) {
            return ['networkMode' => self::NO_NETWORK];
        }

        return [];
    }

    /**
     * Keeps every program of an agent's container from gaining rights; nothing for any other container.
     *
     * @param  ContainerStart  $start
     * @return array<string, list<string>>
     */
    private static function agentRightsOf(ContainerStart $start): array
    {
        $purpose = $start->labels[ContainerStart::PURPOSE_LABEL] ?? null;

        if (! in_array($purpose, [ContainerPurpose::Agent->value, ContainerPurpose::Driver->value], true)) {
            return [];
        }

        return ['securityOptions' => self::NO_NEW_RIGHTS];
    }

    /**
     * What a container that runs a rootless Docker daemon gets beside the others; nothing for any other container.
     *
     * @param  ContainerStart  $start
     * @return array<string, array<mixed>>
     */
    private static function daemonAccessOf(ContainerStart $start): array
    {
        if (! $start->runsDocker) {
            return [];
        }

        return [
            'devices' => [self::TUN_DEVICE],
            'securityOptions' => self::DOCKER_DAEMON_SECURITY,
            'maskedPaths' => [],
            'readOnlyPaths' => [],
        ];
    }

    /**
     * The folders of the container that are kept in memory, each with its most; nothing without one.
     *
     * @param  ContainerStart  $start
     * @return array<string, array<string, string>>
     */
    private static function scratchOf(ContainerStart $start): array
    {
        if ($start->scratchFolders === []) {
            return [];
        }

        return ['memoryFolders' => array_map(self::scratchOptions(...), $start->scratchFolders)];
    }

    /**
     * How a folder in memory of at most the megabytes is mounted, writable for any user.
     */
    private static function scratchOptions(int $megabytes): string
    {
        return "rw,nosuid,nodev,mode=1777,size={$megabytes}m";
    }

    /**
     * What keeps an isolated container from writing anywhere but its scratch folder; nothing for any other container.
     *
     * @param  ContainerStart  $start
     * @return array<string, mixed>
     */
    private static function isolationOf(ContainerStart $start): array
    {
        if (! $start->isIsolated) {
            return [];
        }

        return [
            'isRootReadOnly' => true,
            'memoryFolders' => self::SCRATCH,
            'processLimit' => self::ISOLATED_PROCESS_LIMIT,
            'droppedCapabilities' => ['ALL'],
            'securityOptions' => self::NO_NEW_RIGHTS,
        ];
    }
}
