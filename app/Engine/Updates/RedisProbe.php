<?php

declare(strict_types=1);

namespace App\Engine\Updates;

use ErrorException;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Redis\Factory;
use RedisException;

/**
 * Whether the Redis with the sessions and the cache answers, over a connection of its own that gives up within a second.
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

    public function __construct(
        private Factory $redis,
        #[Config('session.driver')]
        private string $sessionDriver,
        #[Config('cache.default')]
        private string $cacheStore,
    ) {}

    /**
     * Whether a request finds what it needs in Redis; also when the journal keeps nothing there.
     */
    public function isReady(): bool
    {
        return ! $this->isNeeded() || $this->isAnswering();
    }

    /**
     * Whether a request needs Redis for its session or its cache.
     */
    private function isNeeded(): bool
    {
        return in_array(self::DRIVER, [$this->sessionDriver, $this->cacheStore], true);
    }

    /**
     * Whether Redis answers. One that still reads its data in refuses the question, and so is not there yet.
     */
    private function isAnswering(): bool
    {
        try {
            $this->redis->connection(self::CONNECTION)->command('ping');

            return true;
        } catch (RedisException|ErrorException) {
            return false;
        }
    }
}
