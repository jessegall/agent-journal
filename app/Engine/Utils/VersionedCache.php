<?php

declare(strict_types=1);

namespace App\Engine\Utils;

use Closure;
use Illuminate\Contracts\Cache\Repository;
use RuntimeException;

/**
 * Values in the cache that several write at once, without one waiting for another. Each change is a next version, which
 * only the first writer can add; every other writer makes its change again of what stands there then.
 */
final readonly class VersionedCache
{
    /**
     * How long a version that was replaced can still be read, in seconds.
     */
    private const int REPLACED_SECONDS = 300;

    /**
     * How often one change is made again, as another was first each time.
     */
    private const int MOST_TRIES = 100;

    public function __construct(private Repository $cache) {}

    /**
     * The value as it stands now; empty when nothing was kept under the key.
     *
     * @param  string  $key
     * @return array<array-key, mixed>
     */
    public function read(string $key): array
    {
        return $this->newestOf($key)->value;
    }

    /**
     * Makes the value anew of what stands there and gives it back. The change may run more than once, so it does
     * nothing but that. One that changes nothing writes nothing.
     *
     * @param  string  $key
     * @param  int  $seconds  how long the value is kept
     * @param  Closure(array<array-key, mixed>): array<array-key, mixed>  $change
     * @return array<array-key, mixed>
     */
    public function change(string $key, int $seconds, Closure $change): array
    {
        for ($try = 0; $try < self::MOST_TRIES; $try++) {
            $newest = $this->newestOf($key);
            $value = $change($newest->value);

            if ($value === $newest->value || $this->hasAdded($key, $newest->number + 1, $value, $seconds)) {
                return $value;
            }
        }

        throw new RuntimeException("The value of {$key} was changed by others each time.");
    }

    /**
     * Whether the value is the version now; false when another added that version first.
     *
     * @param  string  $key
     * @param  int  $number
     * @param  array<array-key, mixed>  $value
     * @param  int  $seconds
     * @return bool
     */
    private function hasAdded(string $key, int $number, array $value, int $seconds): bool
    {
        if (! $this->cache->add(self::keyOfVersion($key, $number), $value, $seconds)) {
            return false;
        }

        $this->cache->put(self::keyOfNumber($key), $number, $seconds);

        $this->cache->touch(self::keyOfVersion($key, $number - 1), self::REPLACED_SECONDS);

        return true;
    }

    /**
     * The newest version. The number that is kept can lag behind, when who added the last one was cut off, so the
     * versions after it are looked at too.
     */
    private function newestOf(string $key): CachedVersion
    {
        $number = (int) $this->cache->get(self::keyOfNumber($key), 0);
        $value = $this->cache->get(self::keyOfVersion($key, $number), []);

        while (($next = $this->cache->get(self::keyOfVersion($key, $number + 1))) !== null) {
            $value = $next;
            $number++;
        }

        return new CachedVersion($number, $value);
    }

    /**
     * The cache key of one version of the value.
     */
    private static function keyOfVersion(string $key, int $number): string
    {
        return "{$key}:{$number}";
    }

    /**
     * The cache key of the number of the newest version.
     */
    private static function keyOfNumber(string $key): string
    {
        return "{$key}:newest";
    }
}
