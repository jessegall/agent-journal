<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Attributes\ConfigOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Dto\HostFolderAvailability;
use Domain\Projects\Exceptions\ProjectRefused;
use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Scoped;

/**
 * The folder of the server that the agents' Docker has already, where a project folder needs no access of its own, and
 * whether the installation lets a project use a folder of the server at all.
 */
#[Scoped]
final readonly class SharedProjectsFolder
{
    /**
     * @param  bool  $hasHostFolders
     * @param  Option<string>  $folder
     */
    public function __construct(
        #[Config('projects.host_folders')]
        private bool $hasHostFolders,
        #[ConfigOption('projects.host_folder')]
        private Option $folder = new None(),
    ) {}

    /**
     * Whether the folder lies inside the shared projects folder.
     */
    public function contains(string $folder): bool
    {
        return $this->folder
            ->filter(static fn (string $shared): bool => str_starts_with($folder, rtrim($shared, '/').'/'))
            ->isDefined();
    }

    /**
     * Whether a project may use a folder of the server, for a model that refuses one where only volumes are available.
     */
    public function availability(): HostFolderAvailability
    {
        return new HostFolderAvailability($this->hasHostFolders);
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
