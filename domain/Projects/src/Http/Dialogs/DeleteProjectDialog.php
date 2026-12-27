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
use Override;

/**
 * What would be lost with a project, and the Delete that agrees to lose exactly that.
 */
#[Policy(Project::class, Authorize::Delete)]
final readonly class DeleteProjectDialog implements PageDialog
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
