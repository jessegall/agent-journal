<?php

declare(strict_types=1);

namespace App\Deprecated\Processes;

use Illuminate\Contracts\Cache\Repository;

/**
 * Lets a run's live update go out at most once a second while its output is read.
 *
 * @deprecated
 */
final readonly class RunUpdateThrottle
{
    private const int UPDATE_INTERVAL_SECONDS = 1;

    public function __construct(private Repository $cache) {}

    /**
     * Whether an update of the run may go out now; asking takes the turn for the next second.
     */
    public function isDue(string $runId): bool
    {
        return $this->cache->add("process-run-update:{$runId}", true, self::UPDATE_INTERVAL_SECONDS);
    }
}
