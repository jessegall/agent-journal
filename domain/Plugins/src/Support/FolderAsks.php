<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps which process on a user's computer is asked for the files of which check run: one at a time for a run, for as
 * long as sending them may take, and each of them lets files in once.
 */
final readonly class FolderAsks
{
    /**
     * How long an ask waits for the files, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 300;

    public function __construct(private Repository $cache) {}

    /**
     * Keeps that the process is asked for the files of the run; whether no other ask is under way.
     */
    public function open(string $runId, string $processId): bool
    {
        return $this->cache->add(self::keyOf($runId), $processId, self::KEPT_SECONDS_LIMIT);
    }

    /**
     * Whether the process is the one asked for the files of the run, and sends them for the first time.
     */
    public function accept(string $runId, string $processId): bool
    {
        return $this->cache->get(self::keyOf($runId)) === $processId
            && $this->cache->add(self::keyOf($runId).":{$processId}", true, self::KEPT_SECONDS_LIMIT);
    }

    /**
     * Lets go of the ask for the files of the run, so another can follow.
     */
    public function close(string $runId): void
    {
        $this->cache->forget(self::keyOf($runId));
    }

    /**
     * The cache key of the ask of the run.
     */
    private static function keyOf(string $runId): string
    {
        return "plugin-folder-ask:{$runId}";
    }
}
