<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Data\DeletionData;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Requests\DialogRequest;
use Domain\Projects\Http\Support\ProjectDeletionReader;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Override;

/**
 * What would be lost with one copy of a project's files, and the Delete that agrees to lose exactly that.
 */
#[Policy(ProjectStorage::class, Authorize::Delete)]
final readonly class DeleteStorageDialog implements PageDialog
{
    public function __construct(
        private DialogRequest $request,
        private ProjectDeletionReader $deletions,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): DeletionData
    {
        $storageId = $this->request->recordId();
        $project = Project::query()->withStorage($storageId)->firstOrFail();
        $storage = $project->deletableStorage($project->getStorage($storageId));

        return $this->deletions->storageDeletionOf($project, $storage);
    }
}
