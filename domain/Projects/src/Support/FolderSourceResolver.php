<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Options\Option;
use App\Engine\Projects\StorageFormat;
use Domain\Projects\Dto\GitFolder;
use Domain\Projects\Enums\StoragePurpose;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Resources\ProjectStorageResource;
use Illuminate\Container\Attributes\Config;

/**
 * Where the agents' Docker finds a project's storage: a volume by its name, a folder as it is inside the shared projects
 * folder, or else where the server gave it.
 */
final readonly class FolderSourceResolver
{
    public function __construct(
        private SharedProjectsFolder $sharedFolder,
        #[Config('projects.folder_access.daemon_root')]
        private string $exportsFolder,
    ) {}

    /**
     * Where the checkout script finds the storage with its Git: a writer's worktree beside the repository it was made
     * from, any other storage on its own.
     */
    public function gitFolderOf(ProjectStorageResource $storage): GitFolder
    {
        $source = $this->sourceOf($storage);

        if ($storage->purpose->isNot(StoragePurpose::Worktree)) {
            return GitFolder::plain($source);
        }

        $project = Project::query()->findOrFail($storage->projectId);

        $shared = $project->firstStorageCheckoutsOf($storage->id)
            ->flatMap(static fn (ProjectCheckout $checkout): Option => Option::fromValue($checkout->source))
            ->getOrThrow(ProjectRefused::sourceUnreachable());

        $common = $this->sourceOf($shared->asResource());
        $branch = WorktreeLayout::branchOf($project->number, $storage->id);

        return GitFolder::worktree($common, $source, $storage->id, $branch);
    }

    /**
     * The storage's place in the agents' Docker: a volume by its name, a folder by its path there; a folder is refused
     * where the installation has no host folders.
     */
    public function sourceOf(ProjectStorageResource $storage): string
    {
        StorageFormat::assertKnown($storage->format);

        if ($storage->type->is(StorageType::Volume)) {
            return $storage->location;
        }

        $this->sharedFolder->assertAvailable();

        if ($this->sharedFolder->contains($storage->location)) {
            return $storage->location;
        }

        return "{$this->exportsFolder}/{$storage->id}";
    }
}
