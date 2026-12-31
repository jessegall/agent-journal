<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps the projects whose folder service runs from a copy that cannot start the agent of a closed terminal.
 */
final readonly class OldFolderServices
{
    private const string KEY = 'terminals.old-folder-service.';

    public function __construct(private Repository $cache) {}

    /**
     * @param  string  $projectId
     * @return void
     */
    public function note(string $projectId): void
    {
        $this->cache->add(self::KEY.$projectId, true, now()->addHour());
    }

    /**
     * @param  string  $projectId
     * @return void
     */
    public function forget(string $projectId): void
    {
        $this->cache->forget(self::KEY.$projectId);
    }

    /**
     * Whether the service of the project asked for work as an old one within the last hour.
     */
    public function runsFor(string $projectId): bool
    {
        return $this->cache->has(self::KEY.$projectId);
    }
}
