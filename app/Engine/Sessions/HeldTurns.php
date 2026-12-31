<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use Illuminate\Contracts\Queue\Factory;
use Illuminate\Queue\RedisQueue;

/**
 * The turns that do nothing but wait for the answer of their provider. They take no place of another turn: what one needs
 * once it works is weighed for the turns that start after it.
 */
final readonly class HeldTurns
{
    public function __construct(private Factory $queues, private TurnLock $lock) {}

    /**
     * Takes up that the turn of the agent only waits from now on.
     */
    public function add(string $actorId): void
    {
        $this->command('sadd', $actorId);
    }

    /**
     * Takes up that the turn of the agent works again or ended.
     */
    public function remove(string $actorId): void
    {
        $this->command('srem', $actorId);
    }

    /**
     * How many turns only wait now. One whose worker is gone does not count, as it holds no place any more.
     */
    public function count(): int
    {
        return count(array_filter((array) $this->command('smembers'), $this->lock->isTaken(...)));
    }

    /**
     * Runs the command on the set of agents whose turn waits; nothing on a queue that keeps no line.
     */
    private function command(string $name, string ...$arguments): mixed
    {
        $queue = $this->queues->connection(TurnQueue::CONNECTION);

        if (! $queue instanceof RedisQueue) {
            return [];
        }

        return $queue->getConnection()->command($name, ["{$queue->getQueue(null)}:held", ...$arguments]);
    }
}
