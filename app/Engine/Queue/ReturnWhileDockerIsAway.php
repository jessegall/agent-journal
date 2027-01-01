<?php

declare(strict_types=1);

namespace App\Engine\Queue;

use App\Engine\Docker\LostDockerConnection;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\ReadsQueueAttributes;
use Illuminate\Queue\SyncQueue;

/**
 * Puts a queued job in line again when nothing answers at Docker, as right after an update, so it has not failed.
 */
#[Scoped]
final readonly class ReturnWhileDockerIsAway
{
    use ReadsQueueAttributes;

    /**
     * After how many seconds the job looks again.
     */
    public const int SECONDS_BETWEEN = 10;

    /**
     * How long Docker may stay away before a job fails on it.
     */
    public const int AWAY_SECONDS_LIMIT = 300;

    /**
     * Holds when Docker was first missed by a job.
     */
    private const string AWAY_KEY = 'docker.jobs-away-since';

    /**
     * How long that is remembered after the last job that missed it.
     */
    private const int REMEMBERED_SECONDS = 60;

    public function __construct(private Factory $queues, private Repository $cache) {}

    /**
     * Does the job, or has it done later on the connection and queue it came from.
     *
     * @param  object  $job
     * @param  Closure(object): mixed  $next
     * @return mixed
     *
     * @throws ConnectionException
     */
    public function handle(object $job, Closure $next): mixed
    {
        try {
            return $next($job);
        } catch (ConnectionException $failure) {
            if (! $job instanceof ShouldQueue || ! LostDockerConnection::is($failure)) {
                throw $failure;
            }

            $connection = $this->getAttributeValue($job, Connection::class, 'connection');
            $queue = $this->queues->connection($connection);

            // A job that runs at once has a caller who waits for it, and no line to go back to.
            if ($queue instanceof SyncQueue || ! $this->isStillWaitedFor()) {
                throw $failure;
            }

            $name = $this->getAttributeValue($job, Queue::class, 'queue');

            $queue->later(self::SECONDS_BETWEEN, self::unstarted($job), queue: $name);

            return null;
        }
    }

    /**
     * Whether Docker is away for so short that jobs still wait for it.
     */
    private function isStillWaitedFor(): bool
    {
        $now = now()->getTimestamp();
        $since = $this->cache->get(self::AWAY_KEY, $now);

        $this->cache->put(self::AWAY_KEY, $since, self::REMEMBERED_SECONDS);

        return $now - $since < self::AWAY_SECONDS_LIMIT;
    }

    /**
     * The job as it was queued, without the hold a worker has on it.
     */
    private static function unstarted(ShouldQueue $job): ShouldQueue
    {
        if (! property_exists($job, 'job')) {
            return $job;
        }

        return clone ($job, ['job' => null]);
    }
}
