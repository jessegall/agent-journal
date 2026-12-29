<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Dto\WorktreeRemains;
use Domain\Projects\Dto\WorktreeState;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Resources\ProjectStorageResource;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads with Git what would be lost with a folder or volume of a project: what only it holds.
 */
#[Scoped]
final readonly class StorageContentsReader
{
    public function __construct(private CheckoutGitRunner $git, private FolderSourceResolver $folderSources) {}

    /**
     * What only the storage's folder or volume holds.
     */
    public function contentsOf(ProjectStorageResource $storage): StorageContentsData
    {
        return $this->git->contentsOf($this->folderSources->gitFolderOf($storage));
    }

    /**
     * What only the worktree in the storage holds: the files and the commits, without those Git ignores.
     */
    public function worktreeStateOf(ProjectStorageResource $storage): WorktreeState
    {
        return $this->git->stateOf($this->folderSources->gitFolderOf($storage));
    }

    /**
     * What only the worktree in the storage holds, with all that would be lost with it.
     */
    public function worktreeRemainsOf(ProjectStorageResource $storage): WorktreeRemains
    {
        return $this->git->remainsOf($this->folderSources->gitFolderOf($storage));
    }

    /**
     * How many bytes the worktree in the storage takes.
     */
    public function worktreeSizeOf(ProjectStorageResource $storage): int
    {
        return $this->git->sizeOf($this->folderSources->gitFolderOf($storage));
    }

    /**
     * What only each of the storages holds, by its id.
     *
     * @param  iterable<ProjectStorage>  $storages
     * @return array<string, StorageContentsData>
     */
    public function contentsOfEach(iterable $storages): array
    {
        $contents = [];

        foreach ($storages as $storage) {
            $contents[$storage->id] = $this->contentsOf($storage->asResource());
        }

        return $contents;
    }
}
