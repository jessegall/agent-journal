<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\UpdateProject;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Models\Project;

#[Handles(UpdateProjectCommand::class)]
final readonly class UpdateProjectHandler extends CommandHandler
{
    /**
     * Updates the project with the given changes.
     */
    public function handle(Project $project, UpdateProjectData $data): Project
    {
        $project->updateWith($data);

        return $project;
    }
}
