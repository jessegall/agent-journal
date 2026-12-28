<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Http\Dto\ProcessFollower;
use Illuminate\Contracts\Redis\Factory;

/**
 * Keeps which users have a running process on an open page, so what it does is read once for all of them and sent to
 * nobody else.
 */
final readonly class ProcessFollowers
{
    /**
     * How long a page counts as open after it last asked. It asks again once a minute.
     */
    public const int SECONDS = 90;

    private const string KEY = 'processes.followed';

    /**
     * The most pages with a process that one round serves.
     */
    private const int LIMIT = 500;

    public function __construct(private Factory $redis) {}

    /**
     * Notes that the user has these processes on a page, and of which the output is open.
     *
     * @param  string  $userId
     * @param  list<string>  $processIds
     * @param  list<string>  $openIds
     */
    public function follow(string $userId, array $processIds, array $openIds): void
    {
        if ($processIds === []) {
            return;
        }

        $until = now()->addSeconds(self::SECONDS)->getTimestamp();
        $entries = [];

        foreach ($processIds as $processId) {
            $entries[new ProcessFollower($userId, $processId, in_array($processId, $openIds, true))->toText()] = $until;
        }

        $this->redis->connection()->zadd(self::KEY, $entries);
    }

    /**
     * Who follows which process now.
     *
     * @return list<ProcessFollower>
     */
    public function all(): array
    {
        $redis = $this->redis->connection();

        $redis->zremrangebyscore(self::KEY, '-inf', (string) now()->getTimestamp());

        return array_values(array_map(ProcessFollower::fromText(...), $redis->zrange(self::KEY, 0, self::LIMIT - 1)));
    }
}
