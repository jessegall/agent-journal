<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

use Illuminate\Redis\Connections\PhpRedisConnection;

/**
 * The versions one kind of entry is kept for in the shared store, by when a process last began to use them: above the
 * limit, those used longest ago go first.
 */
final class VersionLimit
{
    /**
     * The versions this process counted as used, as keys: once a process is enough.
     *
     * @var array<string, true>
     */
    private array $used = [];

    /**
     * @param  PhpRedisConnection  $redis
     * @param  string  $key  the sorted set the versions stand in
     * @param  int  $limit
     */
    public function __construct(
        private readonly PhpRedisConnection $redis,
        private readonly string $key,
        private readonly int $limit,
    ) {}

    /**
     * Counts the versions as used now.
     *
     * @param  list<string>  $versions
     * @return list<string> the versions above the limit, which are no longer kept
     */
    public function use(array $versions): array
    {
        $new = array_diff_key(array_fill_keys($versions, true), $this->used);

        if ($new === []) {
            return [];
        }

        $this->used += $new;

        $now = microtime(true);
        $scored = array_merge(...array_map(static fn (string $version): array => [$now, $version], array_keys($new)));

        $this->redis->command('zAdd', [$this->key, ...$scored]);

        $excess = (int) $this->redis->command('zCard', [$this->key]) - $this->limit;

        if ($excess <= 0) {
            return [];
        }

        return array_map(strval(...), array_keys((array) $this->redis->command('zPopMin', [$this->key, $excess])));
    }

    /**
     * Every version still kept.
     *
     * @return list<string>
     */
    public function kept(): array
    {
        return array_values((array) $this->redis->command('zRange', [$this->key, 0, -1]));
    }
}
