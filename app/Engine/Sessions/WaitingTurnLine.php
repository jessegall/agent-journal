<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use Illuminate\Contracts\Queue\Factory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\RedisQueue;

/**
 * The turns that wait for an agent at work, a line for each agent. A waiting turn costs nothing: it goes back to the
 * turns queue once its agent is free, in place of being tried again and again by a worker of its own.
 */
final readonly class WaitingTurnLine
{
    /**
     * The seconds until a turn is tried again on a queue that keeps no line.
     */
    private const int RETRY_SECONDS = 2;

    /**
     * Moves the first turn of the agent's line to the turns queue, and forgets the agent once its line is empty. While a
     * person waits for a later turn of that line, the first one is marked too, as it holds that one up.
     */
    private const string MOVE_FIRST = <<<'LUA'
        local turn = redis.call('lpop', KEYS[1])
        if turn then
            if not string.find(turn, ARGV[2], 1, true) then
                for _, later in ipairs(redis.call('lrange', KEYS[1], 0, -1)) do
                    if string.find(later, ARGV[2], 1, true) then
                        turn = '{' .. ARGV[2] .. ',' .. string.sub(turn, 2)
                        break
                    end
                end
            end
            redis.call('rpush', KEYS[2], turn)
            redis.call('rpush', KEYS[3], 1)
        end
        if redis.call('llen', KEYS[1]) == 0 then
            redis.call('del', KEYS[4])
            redis.call('srem', KEYS[5], ARGV[1])
        end
        return turn and 1 or 0
        LUA;

    public function __construct(private Factory $queues) {}

    /**
     * Puts the turn at the end of the agent's line.
     */
    public function add(string $actorId, ShouldQueue $turn): void
    {
        $queue = $this->queues->connection(TurnQueue::CONNECTION);

        if (! $queue instanceof RedisQueue) {
            $queue->later(self::RETRY_SECONDS, $turn);

            return;
        }

        $queue->push($turn, '', $this->lineOf($queue, $actorId));

        // After the turn itself, so an agent is never forgotten while a turn of it waits.
        $queue->getConnection()->command('sadd', [$this->agentsKey($queue), $actorId]);
    }

    /**
     * The agents a turn waits for.
     *
     * @return list<string>
     */
    public function agents(): array
    {
        $queue = $this->queues->connection(TurnQueue::CONNECTION);

        if (! $queue instanceof RedisQueue) {
            return [];
        }

        return array_values((array) $queue->getConnection()->command('smembers', [$this->agentsKey($queue)]));
    }

    /**
     * Puts the first turn that waits for the agent back on the turns queue.
     */
    public function moveFirst(string $actorId): void
    {
        $queue = $this->queues->connection(TurnQueue::CONNECTION);

        if ($queue instanceof RedisQueue) {
            $main = $queue->getQueue(null);
            $line = $queue->getQueue($this->lineOf($queue, $actorId));

            $keys = [$line, $main, "{$main}:notify", "{$line}:notify", $this->agentsKey($queue)];

            $arguments = [...$keys, $actorId, TurnOrder::MARK];

            $queue->getConnection()->command('eval', [self::MOVE_FIRST, $arguments, count($keys)]);
        }
    }

    /**
     * The name of the agent's own line.
     */
    private function lineOf(RedisQueue $queue, string $actorId): string
    {
        $main = str($queue->getQueue(null))->after('queues:');

        return "{$main}-waiting-{$actorId}";
    }

    /**
     * The key of the agents that wait in the queue.
     */
    private function agentsKey(RedisQueue $queue): string
    {
        return "{$queue->getQueue(null)}:waiting-agents";
    }
}
