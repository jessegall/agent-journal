<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps which runs called the journal with their own key, from the moment a call comes in: its record is there only once
 * the call is answered, and never when it was cut off.
 */
final readonly class RunSightingLog
{
    /**
     * How long a run counts as seen after its first call, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 86_400;

    public function __construct(private Repository $cache) {}

    /**
     * Notes that a call of the run came in.
     */
    public function note(string $runId): void
    {
        $this->cache->add(self::keyOf($runId), true, self::KEPT_SECONDS_LIMIT);
    }

    /**
     * Of which of the runs a call came in, also when it was never answered.
     *
     * @param  list<string>  $runIds
     * @return list<string>
     */
    public function seenAmong(array $runIds): array
    {
        $seen = array_filter($this->cache->many(array_map(self::keyOf(...), $runIds)));

        return array_values(array_filter(
            $runIds,
            static fn (string $runId): bool => array_key_exists(self::keyOf($runId), $seen),
        ));
    }

    /**
     * The cache key of the run.
     */
    private static function keyOf(string $runId): string
    {
        return "run-seen:{$runId}";
    }
}
