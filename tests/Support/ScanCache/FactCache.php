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
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Facade;
use LogicException;
use Throwable;

/**
 * Where the scans' facts are kept between runs: Laravel's cache on the Redis named for them, shared by every parallel
 * worker. The application's own Redis never holds them, as it saves all it has to disk. Without a Redis named for them
 * they stay in the memory of one run.
 */
final class FactCache
{
    /**
     * The environment variable with the host of the Redis that keeps the facts.
     */
    public const string HOST_VARIABLE = 'REDIS_SCAN_CACHE_HOST';

    /**
     * The Redis connection of the facts.
     */
    private const string CONNECTION = 'scan-facts';

    /**
     * The port that Redis answers on.
     */
    private const int PORT = 6379;

    /**
     * The Redis database the facts live in.
     */
    private const int DATABASE = 3;

    /**
     * The prefix of every fact's key, the same for every parallel worker.
     */
    private const string PREFIX = 'scan-facts:';

    /**
     * How long an entry is kept after it was last written: a fingerprint nothing asks for again ages out. A day, as the
     * store shares the memory of the computer with everything else on it.
     */
    private const int KEEP_SECONDS = 24 * 3600;

    /**
     * What stands for the checkout's folder in a stored fact, so the main checkout and every worktree share one fact.
     */
    private const string CHECKOUT_MARK = '@checkout@';

    /**
     * The stored form of an empty list of facts.
     */
    private const string NO_FACTS = 'a:0:{}';

    /**
     * Lets go of each lock that still has the owner given, in one request.
     */
    private const string RELEASE_SCRIPT = <<<'LUA'
        for _, key in ipairs(KEYS) do
            if redis.call('get', key) == ARGV[1] then
                redis.call('del', key)
            end
        end
        LUA;

    /**
     * The start of each scan's hash of facts: one Redis hash per version of a scan, one field per version of a file,
     * named by the file's fingerprint, so checkouts with another version of a file each keep their own facts.
     */
    private const string HASH_PREFIX = 'scan-facts:by-version:';

    /**
     * How many versions of files keep their tree and facts: one checkout uses about 17,000, and the others share all
     * but the files they changed. Keep it well above that: a run that needs more than the limit lets go of files it is
     * about to read, and each rule then collects its facts again.
     */
    private const int FILE_VERSIONS = 40000;

    /**
     * How many versions of scans keep their facts: about two of each scan.
     */
    private const int SCAN_VERSIONS = 1000;

    private static Repository|null $repository = null;

    private static string|null $lockOwner = null;

    private static string|null $checkoutFolder = null;

    private static VersionLimit|null $fileVersions = null;

    private static VersionLimit|null $scanVersions = null;

    /**
     * The fields of each scan's hash when the cache lives in memory.
     *
     * @var array<string, array<string, string>>
     */
    private static array $memory = [];

    /**
     * The facts of each file for each scan, or null for a file whose version has none stored; one HMGET per scan, all
     * sent in one pipeline.
     *
     * @param  array<string, array<string, string>>  $fingerprints  by scan identity, then by the file's path
     * @return array<string, array<string, list<mixed>|null>> by scan identity, then by the path given
     */
    public static function many(array $fingerprints): array
    {
        self::useVersions(
            array_keys($fingerprints),
            array_merge(...array_map(array_values(...), array_values($fingerprints))),
        );

        $fieldsByScan = self::fieldsOf($fingerprints);
        $facts = [];

        foreach ($fingerprints as $identity => $fingerprintsOfFiles) {
            $paths = array_keys($fingerprintsOfFiles);
            $fields = array_combine($paths, $fieldsByScan[$identity]);

            foreach ($fields as $path => $field) {
                $facts[$identity][$path] = self::factsOf($field);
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
     * How many versions of files the scan with this identity has facts of.
     */
    public static function countVersionsOf(string $identity): int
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
            foreach ($entriesOfFiles as [$fingerprint, $facts]) {
                $values[self::HASH_PREFIX.$identity][$fingerprint] = self::storedFormOf($facts);
            }
        }

        if (! self::isShared()) {
            // Field by field: a copy of the hash for each file would take longer with every file kept.
            foreach ($values as $hash => $fields) {
                foreach ($fields as $fingerprint => $field) {
                    self::$memory[$hash][$fingerprint] = $field;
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
     * What names this checkout alone in the shared store: every container may hold its checkout in the same folder.
     */
    public static function checkoutKey(): string
    {
        return FileFingerprint::of(gethostname()."\n".self::checkoutFolder());
    }

    /**
     * Counts a version of a file as used now, such as one whose tree is kept before any scan judged it.
     */
    public static function useFileVersion(string $fingerprint): void
    {
        self::useVersions([], [$fingerprint]);
    }

    /**
     * Takes each of these locks that is free, all in one request, for this process to let go with releaseLocks().
     *
     * @param  list<string>  $names
     * @param  int  $seconds
     * @return array<int, true> the places in the list of the locks taken
     */
    public static function takeLocks(array $names, int $seconds): array
    {
        // The facts of memory are this process's own, so nobody else holds a lock on them.
        if ($names === [] || ! self::isShared()) {
            return array_fill_keys(array_keys($names), true);
        }

        $keys = array_map(self::lockKeyOf(...), $names);
        $owner = self::lockOwner();

        $results = self::redis()->pipeline(static function ($pipe) use ($keys, $owner, $seconds): void {
            foreach ($keys as $key) {
                $pipe->set($key, $owner, ['nx', 'ex' => $seconds]);
            }
        });

        return array_fill_keys(array_keys(array_filter((array) $results)), true);
    }

    /**
     * Lets go of the locks this process took with takeLocks(), all in one request.
     *
     * @param  list<string>  $names
     */
    public static function releaseLocks(array $names): void
    {
        if ($names === [] || ! self::isShared()) {
            return;
        }

        $keys = array_map(self::lockKeyOf(...), $names);

        self::redis()->command('eval', [self::RELEASE_SCRIPT, [...$keys, self::lockOwner()], count($keys)]);
    }

    /**
     * The lock a worker holds while it makes the facts of one file, shared by the workers of this checkout alone: a
     * run of another checkout never waits for it.
     */
    public static function lock(string $name, int $seconds): Lock
    {
        $store = self::repository()->getStore();

        if (! $store instanceof LockProvider) {
            throw new LogicException('The fact cache keeps no locks.');
        }

        return $store->lock(self::checkoutKey().':'.$name, $seconds);
    }

    /**
     * The key lock() keeps the lock of that name under.
     */
    private static function lockKeyOf(string $name): string
    {
        return self::PREFIX.self::checkoutKey().':'.$name;
    }

    private static function lockOwner(): string
    {
        return self::$lockOwner ??= bin2hex(random_bytes(8));
    }

    /**
     * Does the work with facts kept in memory that starts empty, as a run with no Redis and nothing walked has.
     *
     * @template TResult
     *
     * @param  \Closure(): TResult  $work
     * @return TResult
     */
    public static function inEmptyMemory(\Closure $work): mixed
    {
        $repository = self::$repository;
        $memory = self::$memory;
        self::$repository = self::storeOn('');
        self::$memory = [];

        try {
            return $work();
        } finally {
            self::$repository = $repository;
            self::$memory = $memory;
        }
    }

    /**
     * The one store every scan cache shares: the Redis named for the facts, under one prefix for every worker, checkout
     * and container, or memory.
     */
    public static function repository(): Repository
    {
        return self::$repository ??= self::storeOn((string) Env::get(self::HOST_VARIABLE));
    }

    /**
     * Whether the store is Redis, shared by every process; otherwise it is this process's memory.
     */
    public static function isShared(): bool
    {
        return ! self::repository()->getStore() instanceof ArrayStore;
    }

    /**
     * Counts these versions of scans and files as used now, and lets go of those the limits leave out: a scan's with
     * all its facts, a file's with its tree and every scan's facts of it.
     *
     * @param  list<string>  $identities
     * @param  list<string>  $fingerprints
     */
    private static function useVersions(array $identities, array $fingerprints): void
    {
        if (! self::isShared()) {
            return;
        }

        $redis = self::redis();

        self::$scanVersions ??= new VersionLimit($redis, self::PREFIX.'used-scans', self::SCAN_VERSIONS);
        self::$fileVersions ??= new VersionLimit($redis, self::PREFIX.'used-files', self::FILE_VERSIONS);

        $oldScans = self::$scanVersions->use($identities);
        $oldFiles = self::$fileVersions->use($fingerprints);

        if ($oldScans !== []) {
            $redis->command('unlink', [array_map(static fn (string $old): string => self::HASH_PREFIX.$old, $oldScans)]);
        }

        if ($oldFiles !== []) {
            self::forgetFiles($redis, self::$scanVersions->kept(), $oldFiles);
        }
    }

    /**
     * Takes away the trees of these versions of files and every scan's facts of them.
     *
     * @param  PhpRedisConnection  $redis
     * @param  list<string>  $identities
     * @param  non-empty-list<string>  $fingerprints
     */
    private static function forgetFiles(PhpRedisConnection $redis, array $identities, array $fingerprints): void
    {
        $keys = array_map(
            static fn (string $fingerprint): string => self::PREFIX.ParsedTreeCache::keyOf($fingerprint),
            $fingerprints,
        );

        $redis->pipeline(static function ($pipe) use ($identities, $fingerprints, $keys): void {
            $pipe->unlink($keys);

            foreach ($identities as $identity) {
                $pipe->hDel(self::HASH_PREFIX.$identity, ...$fingerprints);
            }
        });
    }

    /**
     * The facts of a stored field, with the checkout's folder put back into every path; null when there are none.
     *
     * @param  mixed  $field
     * @return list<mixed>|null
     */
    private static function factsOf(mixed $field): array|null
    {
        if (! is_string($field)) {
            return null;
        }

        // Most rules keep nothing of most files.
        if ($field === self::NO_FACTS) {
            return [];
        }

        $serialized = self::withFolderOf($field, self::CHECKOUT_MARK, self::checkoutFolder());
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
        $versionsByScan = array_map(array_values(...), array_values($fingerprints));

        if (! self::isShared()) {
            return array_combine($identities, array_map(self::memoryFieldsOf(...), $identities, $versionsByScan));
        }

        $results = self::redis()->pipeline(static function ($pipe) use ($identities, $versionsByScan): void {
            foreach ($identities as $location => $identity) {
                $pipe->hMGet(self::HASH_PREFIX.$identity, $versionsByScan[$location]);
            }
        });

        return array_combine($identities, array_map(array_values(...), (array) $results));
    }

    /**
     * @param  string  $identity
     * @param  list<string>  $fingerprints
     * @return list<string|false>
     */
    private static function memoryFieldsOf(string $identity, array $fingerprints): array
    {
        $fields = self::$memory[self::HASH_PREFIX.$identity] ?? [];

        return array_map(static fn (string $each): string|false => $fields[$each] ?? false, $fingerprints);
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
        // Most rules keep nothing of most files.
        if ($facts === []) {
            return self::NO_FACTS;
        }

        return self::withFolderOf(serialize($facts), self::checkoutFolder(), self::CHECKOUT_MARK);
    }

    /**
     * Serialized text with each path in one folder moved to another, wherever it starts in its string, and the length
     * of that string kept right.
     */
    private static function withFolderOf(string $serialized, string $from, string $to): string
    {
        if (! str_contains($serialized, $from.'/')) {
            return $serialized;
        }

        $path = '/(?<![\w.\-\/])'.preg_quote($from, '/').'\//';
        $moved = '';
        $offset = 0;

        while (preg_match('/s:(\d+):"/', $serialized, $match, PREG_OFFSET_CAPTURE, $offset) === 1) {
            $start = $match[0][1] + strlen($match[0][0]);
            $length = (int) $match[1][0];
            $string = (string) preg_replace($path, $to.'/', substr($serialized, $start, $length));

            $moved .= substr($serialized, $offset, $match[0][1] - $offset).'s:'.strlen($string).':"'.$string;
            $offset = $start + $length;
        }

        return $moved.substr($serialized, $offset);
    }

    /**
     * The folder of the checkout these tests run in: the main checkout or a worktree.
     */
    private static function checkoutFolder(): string
    {
        return self::$checkoutFolder ??= dirname(__DIR__, 3);
    }

    /**
     * The store on the Redis at the host; memory without a host or an application, or when that Redis does not answer.
     */
    public static function storeOn(string $host): Repository
    {
        if ($host === '' || Facade::getFacadeApplication() === null) {
            return new Repository(new ArrayStore());
        }

        try {
            $connections = [
                self::CONNECTION => self::connectionTo($host),
                'options' => config('database.redis.options', []),
            ];

            // A manager of its own: one the app resolved before this would never learn a connection added to config.
            $redis = new RedisManager(app(), config('database.redis.client', 'phpredis'), $connections);
            $redis->extend('phpredis', static fn (): CountedRedisConnector => new CountedRedisConnector());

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

    /**
     * The connection to the Redis at the host, with the application's wait times and none of its address or sign-in.
     *
     * @param  string  $host
     * @return array<string, mixed>
     */
    private static function connectionTo(string $host): array
    {
        return [
            ...config('database.redis.cache'),
            'url' => null,
            'host' => $host,
            'port' => self::PORT,
            'username' => null,
            'password' => null,
            'database' => self::DATABASE,
        ];
    }
}
