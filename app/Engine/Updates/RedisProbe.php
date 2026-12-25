<?php

declare(strict_types=1);

namespace App\Engine\Updates;

use App\Engine\Updates\Enums\HoldStatus;
use ErrorException;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Redis\Factory;
use Illuminate\Support\Str;
use RedisException;
use Throwable;

/**
 * Looks whether the Redis with the sessions and the cache replies, over a connection of its own that gives up soon.
 */
final readonly class RedisProbe
{
    /**
     * The connection of the probe.
     */
    private const string CONNECTION = 'probe';

    /**
     * The name of the driver that keeps something in Redis.
     */
    private const string DRIVER = 'redis';

    /**
     * What a failure says when Redis went away, and no other one.
     */
    private const array LOST = [
        'went away',
        'socket',
        'read error on connection',
        'Error while reading',
        'Connection lost',
        'Connection refused',
        'Connection closed',
        'Connection reset',
        'Broken pipe',
        'getaddrinfo',
        'LOADING',
    ];

    public function __construct(
        private Factory $redis,
        #[Config('session.driver')]
        private string $sessionDriver,
        #[Config('cache.default')]
        private string $cacheStore,
    ) {}

    /**
     * Whether requests can be served as far as Redis goes, also when the journal keeps nothing there. A Redis that is
     * still reading its data in does not count yet.
     */
    public function status(): HoldStatus
    {
        if (! $this->isNeeded()) {
            return HoldStatus::Open;
        }

        try {
            $this->redis->connection(self::CONNECTION)->command('ping');

            return HoldStatus::Open;
        } catch (RedisException|ErrorException) {
            return HoldStatus::WithoutRedis;
        }
    }

    /**
     * Whether the failure is that Redis went away, such as while it restarts.
     */
    public static function isLost(Throwable $failure): bool
    {
        return $failure instanceof RedisException && Str::contains($failure->getMessage(), self::LOST);
    }

    /**
     * Whether a request needs Redis for its session or its cache.
     */
    private function isNeeded(): bool
    {
        return in_array(self::DRIVER, [$this->sessionDriver, $this->cacheStore], true);
    }
}
