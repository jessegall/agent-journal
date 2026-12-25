<?php

declare(strict_types=1);

namespace Tests\Support;

use Closure;
use Illuminate\Contracts\Redis\Factory;
use Illuminate\Redis\Connections\Connection;
use Override;
use RedisException;

/**
 * A Redis that refuses every command until it runs, as one that restarts does.
 */
final class RestartingRedis extends Connection implements Factory
{
    public bool $isRunning = false;

    /**
     * @param  string|null  $name
     * @return Connection
     */
    #[Override]
    public function connection($name = null): Connection
    {
        return $this;
    }

    /**
     * @param  string  $method
     * @param  array<array-key, mixed>  $parameters
     * @return bool
     *
     * @throws RedisException
     */
    #[Override]
    public function command($method, array $parameters = []): bool
    {
        if (! $this->isRunning) {
            throw new RedisException('Connection refused');
        }

        return true;
    }

    /**
     * @param  array<array-key, string>|string  $channels
     * @param  Closure  $callback
     * @param  string  $method
     */
    #[Override]
    public function createSubscription($channels, Closure $callback, $method = 'subscribe'): void {}
}
