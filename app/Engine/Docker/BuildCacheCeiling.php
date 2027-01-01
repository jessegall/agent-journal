<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Options\Option;
use App\Engine\Settings\Models\SettingValue;
use App\Engine\Settings\StoredSettingValues;
use Illuminate\Cache\Repository;
use Illuminate\Container\Attributes\Scoped;

/**
 * How large the build cache of the agents' Docker may grow: what a user chose, else a tenth of its disk.
 */
#[Scoped]
final readonly class BuildCacheCeiling
{
    /**
     * The setting a user chooses the ceiling with, in megabytes.
     */
    public const string SETTING = 'engine.build_cache_megabytes';

    private const int MEGABYTE = 1048576;

    private const int LEAST_MEGABYTES = 5120;

    private const int MOST_MEGABYTES = 20480;

    private const int DISK_SHARE = 10;

    public function __construct(
        private StoredSettingValues $chosen,
        private Repository $cache,
    ) {}

    /**
     * The ceiling in bytes; none while nothing was chosen and the size of the disk was never measured.
     *
     * @return Option<int>
     */
    public function bytes(): Option
    {
        return $this->chosen->find(self::SETTING)
            ->map(static fn (SettingValue $chosen): int => (int) $chosen->value)
            ->orElse($this->megabytesOfDisk())
            ->map(static fn (int $megabytes): int => $megabytes * self::MEGABYTE);
    }

    /**
     * The ceiling nobody chose, in megabytes: the least one while the disk was never measured.
     */
    public function defaultMegabytes(): int
    {
        return $this->megabytesOfDisk()->getOrElse(self::LEAST_MEGABYTES);
    }

    /**
     * The ceiling that follows from the size of the disk as it was measured last; nothing is measured for it.
     *
     * @return Option<int>
     */
    private function megabytesOfDisk(): Option
    {
        return Option::fromValue($this->cache->get(VolumeDiskReader::KEPT_KEY))->map(
            static fn (array $space): int => min(
                self::MOST_MEGABYTES,
                max(self::LEAST_MEGABYTES, intdiv($space['totalBytes'], self::DISK_SHARE * self::MEGABYTE)),
            ),
        );
    }
}
