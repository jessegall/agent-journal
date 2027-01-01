<?php

declare(strict_types=1);

namespace Domain\Demos\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerLimit;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Str;

/**
 * Checks in a short closed container that this machine holds the limits of a demo.
 */
final readonly class MachineLimits
{
    public const float CPU_CORES = 0.5;

    public const int MEMORY_BYTES = 512 * 1024 * 1024;

    private const string PROCESSOR = '50000 100000';

    private const int PROCESS_LIMIT = 256;

    private const string SWAP = '0';

    private const int SECONDS_LIMIT = 20;

    private const int REMEMBERED_SECONDS = 3600;

    public function __construct(private ShortLivedContainerRunner $containers, private Repository $cache) {}

    /**
     * The protection this machine does not give; none when all hold.
     *
     * @param  string  $imageId
     * @return Option<string>
     */
    public function missing(string $imageId): Option
    {
        $key = "demos.limits:{$imageId}";

        if ($this->cache->get($key) === true) {
            return new None();
        }

        $missing = $this->probe($imageId);

        if ($missing->isEmpty()) {
            $this->cache->put($key, true, self::REMEMBERED_SECONDS);
        }

        return $missing;
    }

    /**
     * What the container reads of its own limits, compared with what was asked.
     *
     * @param  string  $imageId
     * @return Option<string>
     */
    private function probe(string $imageId): Option
    {
        $name = 'journal-check-demo-limits-'.Str::lower((string) Str::ulid());

        $command = [
            'cat',
            '/sys/fs/cgroup/cpu.max',
            '/sys/fs/cgroup/memory.max',
            '/sys/fs/cgroup/pids.max',
            '/sys/fs/cgroup/memory.swap.max',
        ];

        $start = new ContainerStart($imageId, $name, $command)
            ->isolatedWithin(ContainerLimit::ofBytes(self::CPU_CORES, self::MEMORY_BYTES));

        $printed = [];

        $this->containers->probeImage($start, self::SECONDS_LIMIT, static function (string $piece) use (&$printed): void {
            $printed[] = $piece;
        });

        $read = explode("\n", trim(implode($printed)));

        return match (true) {
            count($read) !== 4 => new Some(__('demos.limits.unknown')),
            trim($read[0]) !== self::PROCESSOR => new Some(__('demos.limits.processor')),
            trim($read[1]) !== (string) self::MEMORY_BYTES => new Some(__('demos.limits.memory')),
            trim($read[2]) !== (string) self::PROCESS_LIMIT => new Some(__('demos.limits.processes')),
            trim($read[3]) !== self::SWAP => new Some(__('demos.limits.swap')),
            default => new None(),
        };
    }
}
