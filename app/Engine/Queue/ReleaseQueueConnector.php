<?php

declare(strict_types=1);

namespace App\Engine\Queue;

use Illuminate\Contracts\Redis\Factory;
use Illuminate\Queue\Connectors\RedisConnector;
use Override;

/**
 * Connects the queues on Redis as ones that know the releases of the journal.
 */
final class ReleaseQueueConnector extends RedisConnector
{
    public function __construct(Factory $redis, private readonly QueueReleases $releases)
    {
        parent::__construct($redis);
    }

    /**
     * {@inheritDoc}
     *
     * @param  array<string, mixed>  $config
     * @return ReleaseQueue
     */
    #[Override]
    public function connect(array $config): ReleaseQueue
    {
        return new ReleaseQueue($this->redis, $config, $this->releases);
    }
}
