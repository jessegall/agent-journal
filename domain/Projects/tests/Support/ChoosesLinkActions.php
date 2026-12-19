<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use Domain\Projects\Commands\UpdateProjectLink\UpdateProjectLinkCommand;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Enums\ProjectLinkChoice;
use Domain\Projects\Models\Project;

/**
 * Applies a choice to a project's link as the page that shows the link sends it.
 */
trait ChoosesLinkActions
{
    /**
     * The command that applies the choice to the link the project has now.
     */
    protected function linkChoice(string $projectId, ProjectLinkChoice $choice): UpdateProjectLinkCommand
    {
        $project = Project::query()->findOrFail($projectId);
        $shown = $project->linkCodeExpiresAt();

        $data = UpdateProjectLinkData::from([
            'choice' => $choice,
            'codeExpiresAt' => $shown,
        ]);

        return new UpdateProjectLinkCommand($projectId, $data);
    }
}
