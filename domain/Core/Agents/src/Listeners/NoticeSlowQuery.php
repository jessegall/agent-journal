<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\RequestLog\Queries\Events\SlowQueryFound;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;

/**
 * Adds each new kind of slow query to its hourly summary.
 */
final readonly class NoticeSlowQuery
{
    public function __construct(private Repository $cache) {}

    /**
     * Counts a logged kind in the hour in which it was reported.
     */
    public function handle(SlowQueryFound $found): void
    {
        $hour = now()->startOfHour();
        $key = self::keyFor($hour);
        $expires = $hour->copy()->addDay();

        $this->cache->add($key, 0, $expires);

        $this->cache->increment($key);
    }

    /**
     * The cache key for the reported kinds in one hour.
     */
    public static function keyFor(Carbon $hour): string
    {
        return "slow-query:summary:{$hour->timestamp}";
    }
}
