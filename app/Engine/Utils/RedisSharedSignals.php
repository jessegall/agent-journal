<?php

declare(strict_types=1);

namespace App\Engine\Utils;

use Illuminate\Contracts\Redis\Factory;
use Illuminate\Redis\Connections\Connection;
use Override;

/**
 * Keeps each signal as a list in Redis. One who waits moves its item from the list into the same list, so the item
 * stays for every other one who waits.
 */
final readonly class RedisSharedSignals implements Contracts\SharedSignals
{
    public function __construct(private Factory $redis) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ring(string $key, int $seconds): void
    {
        $this->connection()->command('rpush', [$key, 'rung']);
        $this->connection()->command('expire', [$key, $seconds]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function wait(string $key, int $seconds): void
    {
        $this->connection()->command('blmove', [$key, $key, 'LEFT', 'RIGHT', $seconds]);
    }

    /**
     * The connection of the cache.
     */
    private function connection(): Connection
    {
        return $this->redis->connection('cache');
    }
}
