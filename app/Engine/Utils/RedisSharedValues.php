<?php

declare(strict_types=1);

namespace App\Engine\Utils;

use Closure;
use Illuminate\Contracts\Redis\Factory;
use Illuminate\Redis\Connections\Connection;
use Illuminate\Support\Str;
use Override;
use RuntimeException;
use Illuminate\Container\Attributes\Scoped;

/**
 * Keeps each value in Redis beside the name of its version. Redis runs a script in one step, so no two changes of the
 * same version are kept.
 */
#[Scoped]
final readonly class RedisSharedValues implements Contracts\SharedValues
{
    /**
     * How often one change is made again, as another was first each time.
     */
    private const int MOST_TRIES = 100;

    /**
     * The version of a value that was never kept.
     */
    private const string NONE = 'none';

    /**
     * Writes the value when its version is the one the change was made of, and says whether it did.
     */
    private const string REPLACE = <<<'LUA'
        local version = redis.call('hget', KEYS[1], 'version')
        if (version or ARGV[1]) ~= ARGV[2] then
            return 0
        end
        redis.call('hset', KEYS[1], 'version', ARGV[3], 'value', ARGV[4])
        redis.call('expire', KEYS[1], ARGV[5])
        return 1
        LUA;

    public function __construct(private Factory $redis) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(string $key): array
    {
        return $this->newestOf($key)->value;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function change(string $key, int $seconds, Closure $change): array
    {
        for ($try = 0; $try < self::MOST_TRIES; $try++) {
            $newest = $this->newestOf($key);
            $value = $change($newest->value);

            if ($value === $newest->value || $this->hasReplaced($key, $newest, $value, $seconds)) {
                return $value;
            }
        }

        throw new RuntimeException("The value of {$key} was changed by others each time.");
    }

    /**
     * Whether the value stands in place of the version it was made of; false when another replaced that first.
     *
     * @param  string  $key
     * @param  SharedValue  $made
     * @param  array<array-key, mixed>  $value
     * @param  int  $seconds
     * @return bool
     */
    private function hasReplaced(string $key, SharedValue $made, array $value, int $seconds): bool
    {
        $replaced = $this->connection()->command('eval', [
            self::REPLACE,
            [$key, self::NONE, $made->version, (string) Str::ulid(), serialize($value), $seconds],
            1,
        ]);

        return (int) $replaced === 1;
    }

    /**
     * The value with the name of its version.
     */
    private function newestOf(string $key): SharedValue
    {
        $fields = $this->connection()->command('hmget', [$key, ['version', 'value']]);

        [$version, $value] = array_values($fields);

        if (! is_string($version) || ! is_string($value)) {
            return new SharedValue(self::NONE, []);
        }

        return new SharedValue($version, unserialize($value, ['allowed_classes' => false]));
    }

    /**
     * The connection of the cache, which has a memory of its own.
     */
    private function connection(): Connection
    {
        return $this->redis->connection('cache');
    }
}
