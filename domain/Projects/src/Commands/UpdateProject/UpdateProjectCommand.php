<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\UpdateProject;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;

/**
 * Changes a project.
 *
 * @extends ProjectCommand<ProjectResource>
 */
final readonly class UpdateProjectCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public UpdateProjectData $data,
    ) {}
}
