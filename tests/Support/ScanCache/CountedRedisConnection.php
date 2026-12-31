<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

use Illuminate\Redis\Connections\PhpRedisConnection;
use Override;

/**
 * A connection to the store of the facts that counts its requests. A pipeline is one request, however many commands it
 * holds.
 */
final class CountedRedisConnection extends PhpRedisConnection
{
    private static int $requestCount = 0;

    /**
     * How many requests this process sent.
     */
    public static function requestCount(): int
    {
        return self::$requestCount;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function command($method, array $parameters = [])
    {
        self::$requestCount++;

        return parent::command($method, $parameters);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pipeline(callable|null $callback = null)
    {
        self::$requestCount++;

        return parent::pipeline($callback);
    }
}
