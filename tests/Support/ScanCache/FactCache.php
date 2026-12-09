<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\RedisStore;
use Illuminate\Cache\Repository;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Facade;
use LogicException;
use Throwable;

/**
 * Where the scans' facts are kept between runs: Laravel's cache on Redis, in a database of its own so no test that
 * clears the application's cache clears it, and shared by every parallel worker. Code that runs without the
 * application, such as a refactoring tool on the host, keeps them in memory for its own run.
 */
final class FactCache
{
    /**
     * The Redis connection of the facts, a copy of the application's cache connection on another database.
     */
    private const string CONNECTION = 'scan-facts';

    /**
     * The Redis database the facts live in.
     */
    private const int DATABASE = 3;

    /**
     * The prefix of every fact's key, the same for every parallel worker.
     */
    private const string PREFIX = 'scan-facts:';

    /**
     * How long an entry is kept after it was last written: a fingerprint nothing asks for again ages out.
     */
    public const int KEEP_SECONDS = 30 * 24 * 3600;

    private static Repository|null $repository = null;

    /**
     * The cache the walker reads and writes the facts through.
     */
    public static function repository(): Repository
    {
        return self::$repository ??= self::redisOrMemory();
    }

    /**
     * The lock the walker holds while it judges one batch of files, shared by every parallel worker.
     */
    public static function lock(string $name, int $seconds): Lock
    {
        $store = self::repository()->getStore();

        if (! $store instanceof LockProvider) {
            throw new LogicException('The fact cache keeps no locks.');
        }

        return $store->lock($name, $seconds);
    }

    private static function redisOrMemory(): Repository
    {
        if (Facade::getFacadeApplication() === null) {
            return new Repository(new ArrayStore());
        }

        try {
            $connection = config('database.redis.cache');
            config(['database.redis.'.self::CONNECTION => [...$connection, 'database' => self::DATABASE]]);
            // A fixed prefix, as parallel testing gives each worker a cache prefix of its own, which would keep the
            // workers from sharing any fact; and every class may come back, as a scan's facts hold its value objects.
            $store = new RedisStore(app('redis'), self::PREFIX, self::CONNECTION, true);
            $store->setLockConnection(self::CONNECTION);
            $repository = Cache::repository($store);
            $repository->get('reachable');

            return $repository;
        } catch (Throwable) {
            return new Repository(new ArrayStore());
        }
    }
}
