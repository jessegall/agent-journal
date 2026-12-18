<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Options\Option;
use Domain\Projects\Dto\HostFolderAvailability;
use Domain\Projects\Exceptions\ProjectRefused;
use Illuminate\Container\Attributes\Config;

/**
 * The folder of the server that the agents' Docker has already, where a project folder needs no access of its own, and
 * whether the installation lets a project use a folder of the server at all.
 */
final readonly class SharedProjectsFolder
{
    public function __construct(
        #[Config('journal.projects.host_folders')]
        private bool $hasHostFolders,
        #[Config('journal.projects.host_folder')]
        private string|null $folder = null,
    ) {}

    /**
     * Whether the folder lies inside the shared projects folder.
     */
    public function contains(string $folder): bool
    {
        $shared = rtrim((string) $this->folder, '/');

        return Option::fromValue($shared)->isDefined() && str_starts_with($folder, "{$shared}/");
    }

    /**
     * Whether a project may use a folder of the server, for a model that refuses one where only volumes are available.
     */
    public function availability(): HostFolderAvailability
    {
        return HostFolderAvailability::from(['isAvailable' => $this->hasHostFolders]);
    }

    /**
     * Refuses a folder when only volumes are available.
     */
    public function assertAvailable(): void
    {
        if (! $this->hasHostFolders) {
            throw ProjectRefused::hostFoldersUnavailable();
        }
    }
}
