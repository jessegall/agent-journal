<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;

/**
 * Reads with Git what would be lost with a folder or volume of a project: what only it holds.
 */
final readonly class StorageContentsReader
{
    public function __construct(private CheckoutGitRunner $git, private FolderSourceResolver $folderSources) {}

    /**
     * What only the storage's folder or volume holds.
     */
    public function contentsOf(ProjectStorage $storage): StorageContentsData
    {
        $source = $this->folderSources->sourceOf($storage);

        return $this->git->contentsOf($source);
    }

    /**
     * What only each volume of the project holds, by the id of its storage.
     *
     * @param  Project  $project
     * @return array<string, StorageContentsData>
     */
    public function volumeContentsOf(Project $project): array
    {
        $contents = [];

        foreach ($project->allVolumeStorages() as $storage) {
            $contents[$storage->id] = $this->contentsOf($storage);
        }

        return $contents;
    }
}
