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
    private const int KEEP_SECONDS = 30 * 24 * 3600;

    /**
     * What stands for the checkout's folder in a stored fact, so the main checkout and every worktree share one fact.
     */
    private const string CHECKOUT_MARK = '@checkout@';

    private static Repository|null $repository = null;

    /**
     * The facts stored under each key, or null for a key with none.
     *
     * @param  list<string>  $keys
     * @return array<string, list<mixed>|null>
     */
    public static function many(array $keys): array
    {
        $stored = self::repository()->many($keys);

        return array_map(self::factsOf(...), $stored);
    }

    /**
     * Stores each key's facts, with every path in them written from the checkout's folder.
     *
     * @param  array<string, list<mixed>>  $factsByKey
     */
    public static function putMany(array $factsByKey): void
    {
        $stored = array_map(self::storedFormOf(...), $factsByKey);

        self::repository()->putMany($stored, self::KEEP_SECONDS);
    }

    /**
     * A file's path from the checkout's folder, the same in the main checkout and in every worktree.
     */
    public static function checkoutPathOf(string $path): string
    {
        $root = self::checkoutFolder().'/';

        return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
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

    /**
     * The one store every scan cache shares: Redis under one prefix for every worker, checkout and container, or memory
     * when Redis cannot be reached.
     */
    public static function repository(): Repository
    {
        return self::$repository ??= self::redisOrMemory();
    }

    /**
     * Whether the store is Redis, shared by every process; otherwise it is this process's memory.
     */
    public static function isShared(): bool
    {
        return ! self::repository()->getStore() instanceof ArrayStore;
    }

    /**
     * The facts of a stored entry, with the checkout's folder put back into every path; null when there are none.
     *
     * @return list<mixed>|null
     */
    private static function factsOf(mixed $stored): array|null
    {
        if (! is_string($stored)) {
            return null;
        }

        $serialized = self::withFolderOf($stored, self::CHECKOUT_MARK, self::checkoutFolder());
        $facts = unserialize($serialized);

        return is_array($facts) ? array_values($facts) : null;
    }

    /**
     * @param  list<mixed>  $facts
     */
    private static function storedFormOf(array $facts): string
    {
        return self::withFolderOf(serialize($facts), self::checkoutFolder(), self::CHECKOUT_MARK);
    }

    /**
     * Serialized text with each string that starts in one folder moved to start in another, its length kept right.
     */
    private static function withFolderOf(string $serialized, string $from, string $to): string
    {
        $pattern = '/s:(\d+):"'.preg_quote($from.'/', '/').'/';
        $lengthChange = strlen($to) - strlen($from);

        return (string) preg_replace_callback(
            $pattern,
            static fn (array $match): string => 's:'.((int) $match[1] + $lengthChange).':"'.$to.'/',
            $serialized,
        );
    }

    /**
     * The folder of the checkout these tests run in: the main checkout or a worktree.
     */
    private static function checkoutFolder(): string
    {
        return dirname(__DIR__, 3);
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
