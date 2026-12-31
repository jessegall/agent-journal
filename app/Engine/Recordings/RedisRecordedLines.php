<?php

declare(strict_types=1);

namespace App\Engine\Recordings;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Recordings\Data\RecordedMessageData;
use Illuminate\Contracts\Redis\Factory;
use Illuminate\Redis\Connections\Connection;
use Override;

/**
 * Keeps the lines as a list in Redis, which numbers and adds each in one step, so the list stands in the order of the
 * numbers whichever program was first.
 */
final readonly class RedisRecordedLines implements Contracts\RecordedLines
{
    /**
     * Numbers the line and adds it. Both keys go by themselves when nobody takes the lines out.
     */
    private const string ADD = <<<'LUA'
        local number = redis.call('incr', KEYS[2])
        redis.call('rpush', KEYS[1], number .. ' ' .. ARGV[1])
        redis.call('expire', KEYS[1], ARGV[2])
        redis.call('expire', KEYS[2], ARGV[2])
        return number
        LUA;

    /**
     * How long lines nobody takes out are kept.
     */
    private const int KEPT_SECONDS = 600;

    /**
     * How a line that holds something no JSON can is still written.
     */
    private const int JSON = JSON_UNESCAPED_SLASHES
        | JSON_UNESCAPED_UNICODE
        | JSON_INVALID_UTF8_SUBSTITUTE
        | JSON_THROW_ON_ERROR;

    public function __construct(private Factory $redis) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function add(string $recordingId, RecordedMessageData $message): int
    {
        $keys = [self::linesKey($recordingId), "recording:{$recordingId}:number"];
        $values = [...$keys, $message->toJson(self::JSON), self::KEPT_SECONDS];

        return (int) $this->connection()->command('eval', [self::ADD, $values, count($keys)]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function take(string $recordingId, int $seconds): Option
    {
        $taken = $this->connection()->command('blpop', [[self::linesKey($recordingId)], $seconds]);

        if (! is_array($taken) || $taken === []) {
            return new None();
        }

        [$number, $line] = explode(' ', $taken[1], 2);

        return new Some(RecordedMessageData::from($line)->withNumber((int) $number));
    }

    /**
     * The key of the list.
     */
    private static function linesKey(string $recordingId): string
    {
        return "recording:{$recordingId}:lines";
    }

    /**
     * The connection of the cache, which has a memory of its own.
     */
    private function connection(): Connection
    {
        return $this->redis->connection('cache');
    }
}
