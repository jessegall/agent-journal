<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use Domain\Projects\Models\ProjectStorage;
use Illuminate\Container\Attributes\Config;

/**
 * Where the agents' Docker finds a connected folder: as it is inside the shared projects folder, or else where the server
 * gave it.
 */
final readonly class FolderSourceResolver
{
    public function __construct(
        private SharedProjectsFolder $sharedFolder,
        #[Config('project-exports.daemon_root')]
        private string $exportsFolder,
    ) {}

    /**
     * The folder's path in the agents' Docker.
     */
    public function sourceOf(ProjectStorage $storage): string
    {
        if ($this->sharedFolder->contains($storage->location)) {
            return $storage->location;
        }

        return "{$this->exportsFolder}/{$storage->id}";
    }
}
