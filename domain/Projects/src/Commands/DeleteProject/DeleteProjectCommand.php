<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteProject;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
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
#[PageCommand(outcome: PageOutcome::List)]
#[Policy(Project::class, Authorize::Delete)]
final readonly class DeleteProjectCommand extends ProjectCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public DeleteProjectData $data,
    ) {}
}
