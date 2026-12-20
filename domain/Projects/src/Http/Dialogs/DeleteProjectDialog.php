<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Http\Data\DeletionData;
use App\Http\Dialogs\DeleteDialog;
use App\Http\Requests\DialogRequest;
use Domain\Projects\Http\Support\ProjectDeletionReader;
use Domain\Projects\Models\Project;
use Override;

/**
 * What would be lost with a project, and the Delete that agrees to lose exactly that.
 */
final readonly class DeleteProjectDialog extends DeleteDialog
{
    public function __construct(private DialogRequest $request, private ProjectDeletionReader $deletions) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): DeletionData
    {
        $project = Project::query()->findOrFail($this->request->recordId());

        return $this->deletions->deletionOf($project);
    }
}
