<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

use Illuminate\Redis\Connectors\PhpRedisConnector;
use Override;

/**
 * Opens connections that count their requests.
 */
final class CountedRedisConnector extends PhpRedisConnector
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function connect(array $config, array $options): CountedRedisConnection
    {
        $open = fn () => parent::connect($config, $options)->client();

        return new CountedRedisConnection($open(), $open, $config);
    }
}
