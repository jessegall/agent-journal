<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\RedisStore;
use Illuminate\Cache\Repository;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Redis\Connections\PhpRedisConnection;
use Illuminate\Redis\RedisManager;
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

    /**
     * The start of each scan's hash of facts: one Redis hash per scan, one field per file, named by the file's path
     * from the checkout and holding the file's fingerprint with its facts.
     */
    private const string HASH_PREFIX = 'scan-facts:by-file:';

    /**
     * What parts a field's fingerprint from its facts.
     */
    private const string FINGERPRINT_END = "\n";

    private static Repository|null $repository = null;

    /**
     * The fields of each scan's hash when the cache lives in memory.
     *
     * @var array<string, array<string, string>>
     */
    private static array $memory = [];

    /**
     * The facts of each file for each scan, or null for a file whose stored facts are missing or of another
     * fingerprint; one HMGET per scan, all sent in one pipeline.
     *
     * @param  array<string, array<string, string>>  $fingerprints  by scan identity, then by the file's checkout path
     * @return array<string, array<string, list<mixed>|null>> by scan identity, then by the file's checkout path
     */
    public static function many(array $fingerprints): array
    {
        $fieldsByScan = self::fieldsOf($fingerprints);
        $facts = [];

        foreach ($fingerprints as $identity => $fingerprintsOfFiles) {
            $paths = array_keys($fingerprintsOfFiles);
            $fields = array_combine($paths, $fieldsByScan[$identity]);

            foreach ($fingerprintsOfFiles as $path => $fingerprint) {
                $facts[$identity][$path] = self::factsOf($fields[$path], $fingerprint);
            }
        }

        return $facts;
    }

    /**
     * Which of these keys hold a value, asked in one go without reading any.
     *
     * @param  list<string>  $keys
     * @return list<bool>
     */
    public static function areKept(array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        $results = self::redis()->pipeline(static function ($pipe) use ($keys): void {
            foreach ($keys as $key) {
                $pipe->exists(self::PREFIX.$key);
            }
        });

        return array_map(boolval(...), array_values((array) $results));
    }

    /**
     * How many files the scan with this identity has facts of.
     */
    public static function countFilesOf(string $identity): int
    {
        if (! self::isShared()) {
            return count(self::$memory[self::HASH_PREFIX.$identity] ?? []);
        }

        return (int) self::redis()->command('hLen', [self::HASH_PREFIX.$identity]);
    }

    /**
     * Stores each file's facts for each scan under its fingerprint, with every path in them written from the
     * checkout's folder; one HSET per scan, all sent in one pipeline.
     *
     * @param  array<string, array<string, array{string, list<mixed>}>>  $entries  by scan identity, then by the file's
     *                                                                             checkout path: its fingerprint and its facts
     */
    public static function putMany(array $entries): void
    {
        $values = [];

        foreach ($entries as $identity => $entriesOfFiles) {
            foreach ($entriesOfFiles as $path => [$fingerprint, $facts]) {
                $stored = self::storedFormOf($facts);

                $values[self::HASH_PREFIX.$identity][$path] = $fingerprint.self::FINGERPRINT_END.$stored;
            }
        }

        if (! self::isShared()) {
            // Field by field: a copy of the hash for each file would take longer with every file kept.
            foreach ($values as $hash => $fields) {
                foreach ($fields as $path => $field) {
                    self::$memory[$hash][$path] = $field;
                }
            }

            return;
        }

        self::redis()->pipeline(static function ($pipe) use ($values): void {
            foreach ($values as $hash => $fields) {
                $pipe->hMSet($hash, $fields);

                $pipe->expire($hash, self::KEEP_SECONDS);
            }
        });
    }

    /**
     * A file's path from the checkout's folder, the same in the main checkout and in every worktree.
     */
    public static function checkoutPathOf(string $path): string
    {
        $root = self::checkoutFolder().'/';

        if (str_starts_with($path, $root)) {
            return substr($path, strlen($root));
        }

        return $path;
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
     * @param  mixed  $field
     * @param  string  $fingerprint
     * @return list<mixed>|null
     */
    private static function factsOf(mixed $field, string $fingerprint): array|null
    {
        $start = $fingerprint.self::FINGERPRINT_END;

        if (! is_string($field) || ! str_starts_with($field, $start)) {
            return null;
        }

        $stored = substr($field, strlen($start));
        $serialized = self::withFolderOf($stored, self::CHECKOUT_MARK, self::checkoutFolder());
        $facts = unserialize($serialized);

        if (is_array($facts)) {
            return array_values($facts);
        }

        return null;
    }

    /**
     * Each scan's stored fields of the files asked for, in the order they were asked for; false for a missing field.
     *
     * @param  array<string, array<string, string>>  $fingerprints  by scan identity, then by the file's checkout path
     * @return array<string, list<string|false>>
     */
    private static function fieldsOf(array $fingerprints): array
    {
        $identities = array_keys($fingerprints);
        $pathsByScan = array_map(array_keys(...), array_values($fingerprints));

        if (! self::isShared()) {
            return array_combine($identities, array_map(self::memoryFieldsOf(...), $identities, $pathsByScan));
        }

        $results = self::redis()->pipeline(static function ($pipe) use ($identities, $pathsByScan): void {
            foreach ($identities as $location => $identity) {
                $pipe->hMGet(self::HASH_PREFIX.$identity, $pathsByScan[$location]);
            }
        });

        return array_combine($identities, array_map(array_values(...), (array) $results));
    }

    /**
     * @param  string  $identity
     * @param  list<string>  $paths
     * @return list<string|false>
     */
    private static function memoryFieldsOf(string $identity, array $paths): array
    {
        $fields = self::$memory[self::HASH_PREFIX.$identity] ?? [];

        return array_map(static fn (string $path): string|false => $fields[$path] ?? false, $paths);
    }

    /**
     * The Redis connection the facts live on.
     */
    private static function redis(): PhpRedisConnection
    {
        $store = self::repository()->getStore();

        if (! $store instanceof RedisStore) {
            throw new LogicException('The fact cache is not on Redis.');
        }

        $connection = $store->connection();

        if (! $connection instanceof PhpRedisConnection) {
            throw new LogicException('The fact cache needs the phpredis extension.');
        }

        return $connection;
    }

    /**
     * @param  list<mixed>  $facts
     * @return string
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
        if (! str_contains($serialized, $from.'/')) {
            return $serialized;
        }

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

    /**
     * @return Repository
     */
    private static function redisOrMemory(): Repository
    {
        if (Facade::getFacadeApplication() === null) {
            return new Repository(new ArrayStore());
        }

        try {
            $connection = config('database.redis.cache');

            $connections = [
                self::CONNECTION => [
                    ...$connection,
                    'database' => self::DATABASE,
                ],
                'options' => config('database.redis.options', []),
            ];

            // A manager of its own: one the app resolved before this would never learn a connection added to config.
            $redis = new RedisManager(app(), config('database.redis.client', 'phpredis'), $connections);
            // A fixed prefix, as parallel testing gives each worker a cache prefix of its own, which would keep the
            // workers from sharing any fact; and every class may come back, as a scan's facts hold its value objects.
            $store = new RedisStore($redis, self::PREFIX, self::CONNECTION, true);

            $store->setLockConnection(self::CONNECTION);

            $repository = Cache::repository($store);

            $repository->get('reachable');

            return $repository;
        } catch (Throwable) {
            return new Repository(new ArrayStore());
        }
    }
}
