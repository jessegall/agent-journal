<?php

declare(strict_types=1);

namespace App\Engine\Queue;

use Illuminate\Contracts\Redis\Factory;
use Illuminate\Queue\Jobs\RedisJob;
use Illuminate\Queue\RedisQueue;
use Override;

/**
 * The queue on Redis, which puts a job a later release queued back for a worker of that release.
 */
final class ReleaseQueue extends RedisQueue
{
    /**
     * The seconds until a job put back is in line again.
     */
    private const int SECONDS_AWAY = 1;

    /**
     * Takes the claimed job off and has it wait as it was queued, so no attempt of it is counted.
     */
    private const string PUT_BACK = <<<'LUA'
        if redis.call('zrem', KEYS[2], ARGV[1]) == 1 then
            redis.call('zadd', KEYS[1], ARGV[3], ARGV[2])
        end
        return 1
        LUA;

    /**
     * Whether the release of this program was noted through this queue.
     */
    private bool $isNoted = false;

    /**
     * @param  Factory  $redis
     * @param  array<string, mixed>  $config  the settings of the connection
     * @param  QueueReleases  $releases
     */
    public function __construct(Factory $redis, array $config, private readonly QueueReleases $releases)
    {
        parent::__construct(
            $redis,
            $config['queue'],
            $config['connection'] ?? null,
            $config['retry_after'] ?? 60,
            $config['block_for'] ?? null,
            $config['after_commit'] ?? false,
            $config['migration_batch_size'] ?? -1,
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pop($queue = null, $index = 0)
    {
        // A release is noted before it takes its first job, also while its line is empty.
        if (! $this->isNoted) {
            $this->releases->note($this->getConnection());

            $this->isNoted = true;
        }

        $job = parent::pop($queue, $index);

        if (! $job instanceof RedisJob || ! $this->releases->isOfLater($this->getConnection(), $job->getRawBody())) {
            return $job;
        }

        $line = $this->getQueueRedisKey($queue);
        $availableAt = $this->availableAt(self::SECONDS_AWAY);
        $keys = ["{$line}:delayed", "{$line}:reserved"];
        $arguments = [...$keys, $job->getReservedJob(), $job->getRawBody(), $availableAt];

        $this->getConnection()->command('eval', [self::PUT_BACK, $arguments, 2]);

        return null;
    }
}
