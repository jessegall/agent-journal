<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteProject;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectLeftoverResource;

/**
 * Deletes a project, keeping its backups and writing down what is left of it to clean up.
 *
 * @extends ProjectCommand<ProjectLeftoverResource>
 */
#[Atomic]
final readonly class DeleteProjectCommand extends ProjectCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public DeleteProjectData $data,
    ) {}
}
