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
 * What would be lost with the project the dialog is opened for.
 *
 * @implements PageResolver<ProjectDeletionData>
 */
final readonly class ProjectDeletionResolver implements PageResolver
{
    public function __construct(private DialogRequest $request, private ProjectDeletionReader $deletions) {}

    /**
     * The deletion, or that the project's files are being read.
     */
    #[Override]
    public function resolve(): ProjectDeletionData
    {
        $project = Project::query()->findOrFail($this->request->recordId());

        return $this->deletions->shownOf(
            __('projects.actions.delete_question'),
            $project->allVolumeStorages(),
            $this->deletions->deletionOf($project),
        );
    }
}
