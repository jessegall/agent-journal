<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\UpdateProject;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Models\Project;

/**
 * Changes a project.
 */
final readonly class UpdateProjectCommand extends ProjectCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Project::class)]
        public string $projectId,
        public UpdateProjectData $data,
    ) {}
}
