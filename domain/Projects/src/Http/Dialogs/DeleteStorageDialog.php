<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Authorization\Authorize;
use App\Http\Data\DeletionData;
use App\Http\Dialogs\DeleteDialog;
use App\Http\Requests\DialogRequest;
use Domain\Projects\Http\Support\ProjectDeletionReader;
use Domain\Projects\Models\Project;
use Illuminate\Contracts\Auth\Access\Gate;
use Override;

/**
 * What would be lost with one copy of a project's files, and the Delete that agrees to lose exactly that.
 */
final readonly class DeleteStorageDialog extends DeleteDialog
{
    public function __construct(
        private DialogRequest $request,
        private ProjectDeletionReader $deletions,
        private Gate $gate,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): DeletionData
    {
        $storageId = $this->request->recordId();
        $project = Project::query()->withStorage($storageId)->firstOrFail();

        abort_unless($this->gate->allows(Authorize::Update, $project), 404);

        $storage = $project->deletableStorage($project->getStorage($storageId));

        return $this->deletions->storageDeletionOf($project, $storage);
    }
}
