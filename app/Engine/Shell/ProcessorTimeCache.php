<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Shell\Enums\ProcessorUse;
use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps the processor time that the commands of an agent's processes and shell segments used, as its machine reports
 * it.
 */
final readonly class ProcessorTimeCache
{
    /**
     * How long a reading is kept, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 3600;

    /**
     * The seconds within which a reading, or a rise of the time, still counts for now.
     */
    private const int RECENT_SECONDS = 180;

    public function __construct(private Repository $cache) {}

    /**
     * Records a reading of the processor time of each of the agent's processes and segments.
     *
     * @param  string  $actorId
     * @param  array<string, float>  $seconds  by the id of the process or segment
     */
    public function record(string $actorId, array $seconds): void
    {
        $now = now()->getTimestamp();

        foreach ($seconds as $id => $used) {
            $key = $this->keyOf($actorId, $id);

            $first = [
                'seconds' => $used,
                'firstReadAt' => $now,
                'risenAt' => 0,
            ];

            $reading = $this->cache->get($key, $first);
            $isRisen = $used > $reading['seconds'];

            $reading['risenAt'] = $isRisen ? $now : $reading['risenAt'];
            $reading['seconds'] = $used;
            $reading['readAt'] = $now;

            $this->cache->put($key, $reading, self::KEPT_SECONDS_LIMIT);
        }
    }

    /**
     * Whether one of these processes or segments of the agent used the processor in the last minutes; unknown without
     * two readings, of which the last is recent.
     *
     * @param  string  $actorId
     * @param  list<string>  $ids
     * @return ProcessorUse
     */
    public function useOf(string $actorId, array $ids): ProcessorUse
    {
        $recentFrom = now()->getTimestamp() - self::RECENT_SECONDS;
        $use = ProcessorUse::Unknown;

        foreach ($ids as $id) {
            $reading = $this->cache->get($this->keyOf($actorId, $id));

            if ($reading === null || $reading['readAt'] < $recentFrom) {
                continue;
            }

            // A rise needs two readings.
            if ($reading['firstReadAt'] === $reading['readAt']) {
                continue;
            }

            if ($reading['risenAt'] >= $recentFrom) {
                return ProcessorUse::Working;
            }

            $use = ProcessorUse::Idle;
        }

        return $use;
    }

    /**
     * The cache key of the readings of one process or segment.
     */
    private function keyOf(string $actorId, string $id): string
    {
        return "processor-time:{$actorId}:{$id}";
    }
}
