<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps which process on a user's machine is to send the files of which check run: one at a time for a run, for as
 * long as sending them may take, and each of them lets files in once.
 */
final readonly class FolderRequestStore
{
    /**
     * How long a request stays open, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 300;

    public function __construct(private Repository $cache) {}

    /**
     * Keeps that the process is to send the files of the run; whether no other request is open.
     */
    public function open(string $runId, string $processId): bool
    {
        return $this->cache->add(self::keyOf($runId), $processId, self::KEPT_SECONDS_LIMIT);
    }

    /**
     * Whether the process is the one that is to send the files of the run, and sends them for the first time.
     */
    public function accept(string $runId, string $processId): bool
    {
        return $this->cache->get(self::keyOf($runId)) === $processId
            && $this->cache->add(self::keyOf($runId).":{$processId}", true, self::KEPT_SECONDS_LIMIT);
    }

    /**
     * Closes the request for the files of the run, so another can follow.
     */
    public function close(string $runId): void
    {
        $this->cache->forget(self::keyOf($runId));
    }

    /**
     * The cache key of the request of the run.
     */
    private static function keyOf(string $runId): string
    {
        return "plugin-folder-request:{$runId}";
    }
}
