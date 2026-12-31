<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Sessions\Contracts\TurnForPerson;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Queue\RedisQueue;
use Illuminate\Support\Arr;

/**
 * Keeps the turns a person waits for in front of the line, before those an agent, a process or the journal began. Among
 * themselves both stay in the order they came.
 */
final readonly class TurnOrder
{
    /**
     * The mark in the payload of a turn a person waits for. The quotes of a text in a payload are escaped, so no message
     * can hold it.
     */
    public const string MARK = '"isForPerson":true';

    /**
     * Writes the line anew with the marked turns in front, when one of them stands behind another turn.
     */
    private const string PUT_PEOPLE_FIRST = <<<'LUA'
        local people, others, isOutOfOrder = {}, {}, false
        for _, turn in ipairs(redis.call('lrange', KEYS[1], 0, -1)) do
            if string.find(turn, ARGV[1], 1, true) then
                isOutOfOrder = isOutOfOrder or #others > 0
                table.insert(people, turn)
            else
                table.insert(others, turn)
            end
        end
        if not isOutOfOrder then
            return 0
        end
        redis.call('del', KEYS[1])
        for _, turns in ipairs({people, others}) do
            for _, turn in ipairs(turns) do
                redis.call('rpush', KEYS[1], turn)
            end
        end
        return 1
        LUA;

    public function __construct(private Factory $queues) {}

    /**
     * What the payload of a job gets beside its own values: the mark for a turn a person waits for.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, bool>
     */
    public static function markOf(array $payload): array
    {
        $job = Arr::get($payload, 'data.command');

        if ($job instanceof TurnForPerson && $job->isForPerson) {
            return ['isForPerson' => true];
        }

        return [];
    }

    /**
     * The turns at the end of the line, as many as this; none on a queue that keeps no line.
     *
     * @param  int  $count
     * @return list<object>
     */
    public function lastOf(int $count): array
    {
        $queue = $this->queues->connection(TurnQueue::CONNECTION);

        if (! $queue instanceof RedisQueue || $count < 1) {
            return [];
        }

        $payloads = (array) $queue->getConnection()->command('lrange', [$queue->getQueue(null), -$count, -1]);

        return array_values(array_map(self::turnIn(...), $payloads));
    }

    /**
     * The turn the payload holds.
     */
    private static function turnIn(string $payload): object
    {
        return unserialize(Arr::string(json_decode($payload, true), 'data.command'));
    }

    /**
     * Brings the turns a person waits for to the front, in one step; nothing on a queue that keeps no line.
     */
    public function putPeopleFirst(): void
    {
        $queue = $this->queues->connection(TurnQueue::CONNECTION);

        if ($queue instanceof RedisQueue) {
            $arguments = [$queue->getQueue(null), self::MARK];

            $queue->getConnection()->command('eval', [self::PUT_PEOPLE_FIRST, $arguments, 1]);
        }
    }
}
