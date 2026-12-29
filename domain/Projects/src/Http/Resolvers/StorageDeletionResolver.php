<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\DialogRequest;
use Domain\Projects\Data\ProjectDeletionData;
use Domain\Projects\Http\Support\ProjectDeletionReader;
use Domain\Projects\Models\Project;
use Override;

/**
 * What would be lost with the copy the dialog is opened for.
 *
 * @implements PageResolver<ProjectDeletionData>
 */
final readonly class StorageDeletionResolver implements PageResolver
{
    public function __construct(private DialogRequest $request, private ProjectDeletionReader $deletions) {}

    /**
     * The deletion, or that the copy's files are being read.
     */
    #[Override]
    public function resolve(): ProjectDeletionData
    {
        $storageId = $this->request->recordId();
        $project = Project::query()->withStorage($storageId)->firstOrFail();
        $storage = $project->deletableStorage($project->getStorage($storageId));

        return $this->deletions->shownOf(
            __('projects.storage_delete_dialog.title'),
            [$storage],
            $this->deletions->storageDeletionOf($project, $storage),
        );
    }
}
