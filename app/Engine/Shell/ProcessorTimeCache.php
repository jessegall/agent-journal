<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Enums\ProcessorUse;
use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps the processor time that the commands of an agent's processes and shell segments used, as its machine reports
 * it every minute.
 */
final readonly class ProcessorTimeCache
{
    /**
     * How long a reading is kept, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 3600;

    /**
     * The seconds within which a use of the processor still counts for now.
     */
    private const int RECENT_SECONDS = 180;

    /**
     * The most seconds between two readings that belong together. After a longer gap, such as of a closed laptop or of
     * a minute in which the time could not be read, what happened in between is unknown.
     */
    private const int GAP_SECONDS_LIMIT = 110;

    /**
     * The processor seconds a program may use while it only waits, for its own clocks.
     */
    private const float WAITING_SECONDS_LIMIT = 0.1;

    public function __construct(private Repository $cache) {}

    /**
     * Records a reading of the processor time of each of the agent's processes and segments. Any change counts as use:
     * the time falls when a program of the command ends.
     *
     * @param  string  $actorId
     * @param  array<string, float>  $seconds  by the id of the process or segment
     */
    public function record(string $actorId, array $seconds): void
    {
        $now = now()->getTimestamp();

        foreach ($seconds as $id => $used) {
            $first = [
                'seconds' => $used,
                'firstReadAt' => $now,
                'usedAt' => 0,
                'readAt' => $now,
            ];

            $reading = $this->readingOf($actorId, $id)->getOrElse($first);

            if (abs($used - $reading['seconds']) >= self::WAITING_SECONDS_LIMIT) {
                $reading['seconds'] = $used;
                $reading['usedAt'] = $now;
            }

            $reading['readAt'] = $now;

            $this->cache->put($this->keyOf($actorId, $id), $reading, self::KEPT_SECONDS_LIMIT);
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
            foreach ($this->readingOf($actorId, $id) as $reading) {
                // A use of the processor needs two readings.
                if ($reading['firstReadAt'] === $reading['readAt']) {
                    continue;
                }

                if ($reading['usedAt'] >= $recentFrom) {
                    return ProcessorUse::Working;
                }

                $use = ProcessorUse::Idle;
            }
        }

        return $use;
    }

    /**
     * Since when the process or segment of the agent used no processor time, as a Unix timestamp; none when that is not
     * known up to now.
     *
     * @param  string  $actorId
     * @param  string  $id
     * @return Option<int>
     */
    public function idleSince(string $actorId, string $id): Option
    {
        return $this->readingOf($actorId, $id)
            ->map(static fn (array $reading): int => max($reading['firstReadAt'], $reading['usedAt']));
    }

    /**
     * What is known of the process or segment; none when its last reading is too long ago.
     *
     * @param  string  $actorId
     * @param  string  $id
     * @return Option<array{seconds: float, firstReadAt: int, usedAt: int, readAt: int}>
     */
    private function readingOf(string $actorId, string $id): Option
    {
        $reading = $this->cache->get($this->keyOf($actorId, $id));

        if ($reading === null || $reading['readAt'] < now()->getTimestamp() - self::GAP_SECONDS_LIMIT) {
            return new None();
        }

        return new Some($reading);
    }

    /**
     * The cache key of the readings of one process or segment.
     */
    private function keyOf(string $actorId, string $id): string
    {
        return "processor-use:{$actorId}:{$id}";
    }
}
