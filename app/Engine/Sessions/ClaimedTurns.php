<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Sessions\Contracts\AgentTurn;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Queue\RedisQueue;
use Illuminate\Support\Arr;

/**
 * The turns a worker has claimed. One whose worker is gone goes back in line; one a worker still runs is left, also when
 * that worker is of another dispatcher.
 */
final readonly class ClaimedTurns
{
    /**
     * How long after its claim a turn is first looked at, as its worker takes the agent's lock just after the claim.
     */
    private const int SECONDS_OLD = 30;

    /**
     * Puts the claimed turn back in line, unless its worker ended it meanwhile.
     */
    private const string PUT_BACK = <<<'LUA'
        if redis.call('zrem', KEYS[2], ARGV[1]) == 1 then
            redis.call('rpush', KEYS[1], ARGV[1])
            redis.call('rpush', KEYS[3], 1)
        end
        return 1
        LUA;

    public function __construct(private Factory $queues, private TurnLock $lock, private Repository $config) {}

    /**
     * Puts back each turn claimed a while ago whose agent runs no turn now.
     */
    public function release(): void
    {
        $queue = $this->queues->connection(TurnQueue::CONNECTION);

        if (! $queue instanceof RedisQueue) {
            return;
        }

        $line = $queue->getQueue(null);
        $seconds = $this->config->integer('queue.connections.'.TurnQueue::CONNECTION.'.retry_after') - self::SECONDS_OLD;
        $claimedBefore = CarbonImmutable::now()->addSeconds($seconds)->getTimestamp();
        $range = ["{$line}:reserved", '-inf', $claimedBefore];
        $claimed = (array) $queue->getConnection()->command('zrangebyscore', $range);
        $keys = [$line, "{$line}:reserved", "{$line}:notify"];

        foreach (array_filter($claimed, $this->isLeft(...)) as $payload) {
            $queue->getConnection()->command('eval', [self::PUT_BACK, [...$keys, $payload], count($keys)]);
        }
    }

    /**
     * Whether no worker runs a turn of the agent of the claimed job.
     */
    private function isLeft(string $payload): bool
    {
        $command = Arr::get(json_decode($payload, true), 'data.command');

        if ($command === null) {
            return true;
        }

        $job = unserialize($command);

        if (! $job instanceof AgentTurn) {
            return true;
        }

        return ! $job->turnActorId()->filter($this->lock->isTaken(...))->isDefined();
    }
}
