<?php

declare(strict_types=1);

namespace App\Engine\Queue;

use Illuminate\Contracts\Queue\Factory;
use Illuminate\Queue\RedisQueue;

/**
 * Counts the jobs of a queue connection that wait and that are taken.
 */
final readonly class LineCounter
{
    public function __construct(private Factory $queues) {}

    /**
     * How many jobs wait to run now, those whose delay is over included; one still delayed or taken is left out.
     */
    public function countReady(string $connection, string|null $name = null): int
    {
        $queue = $this->queues->connection($connection);

        if ($queue instanceof RedisQueue) {
            $line = $queue->getQueue($name);

            $queue->migrateExpiredJobs("{$line}:delayed", $line);
        }

        return $queue->pendingSize($name);
    }

    /**
     * How many jobs a worker has taken.
     */
    public function countTaken(string $connection, string|null $name = null): int
    {
        return $this->queues->connection($connection)->reservedSize($name);
    }
}
