<?php

declare(strict_types=1);

namespace App\Engine\Storage;

use App\Engine\Docker\VolumeDiskReader;
use App\Engine\Options\Option;
use Illuminate\Contracts\Cache\Repository;

/**
 * How much the journal may take on the disk when nobody chose it: a share of the disk, between two bounds.
 */
final readonly class StorageLimit
{
    /**
     * The setting a user chooses the limit with, in gigabytes.
     */
    public const string SETTING = 'engine.storage_limit_gigabytes';

    public const int GIGABYTE = 1073741824;

    private const int LEAST_GIGABYTES = 20;

    private const int MOST_GIGABYTES = 100;

    private const float DISK_SHARE = 0.15;

    public function __construct(private Repository $cache) {}

    /**
     * The limit that follows from the disk as it was measured last: the least one while it never was.
     */
    public function defaultGigabytes(): int
    {
        return Option::fromValue($this->cache->get(VolumeDiskReader::KEPT_KEY))
            ->map(static fn (array $space): int => self::gigabytesOf($space['totalBytes']))
            ->getOrElse(self::LEAST_GIGABYTES);
    }

    /**
     * The limit for a disk of that size.
     */
    private static function gigabytesOf(int $totalBytes): int
    {
        $gigabytes = (int) floor($totalBytes * self::DISK_SHARE / self::GIGABYTE);

        return min(self::MOST_GIGABYTES, max(self::LEAST_GIGABYTES, $gigabytes));
    }
}
