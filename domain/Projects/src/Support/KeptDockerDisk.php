<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Docker\Exceptions\DiskUnreachable;
use App\Engine\Options\Option;
use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Client\ConnectionException;

/**
 * Keeps the last measured space of the disk the projects keep their Docker on.
 */
final readonly class KeptDockerDisk
{
    private const string KEY = 'projects.docker-disk';

    public function __construct(private Repository $cache) {}

    /**
     * Keeps what the measurement gives; one that cannot reach the disk leaves no figure.
     *
     * @param  Closure(): DiskSpace  $measure
     */
    public function keep(Closure $measure): void
    {
        try {
            $space = $measure();
        } catch (DiskUnreachable|ConnectionException) {
            $this->cache->forget(self::KEY);

            return;
        }

        $this->cache->forever(self::KEY, [
            'totalBytes' => $space->totalBytes,
            'freeBytes' => $space->freeBytes,
        ]);
    }

    /**
     * The last measured space; none before the first measurement and after one that failed.
     *
     * @return Option<DiskSpace>
     */
    public function last(): Option
    {
        $kept = Option::fromValue($this->cache->get(self::KEY));

        return $kept->map(static fn (array $space): DiskSpace => new DiskSpace($space['totalBytes'], $space['freeBytes']));
    }
}
