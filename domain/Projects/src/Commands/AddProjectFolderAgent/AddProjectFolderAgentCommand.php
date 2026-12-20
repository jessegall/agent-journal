<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\AddProjectFolderAgent;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;

/**
 * Lets the agent that acts work in the project's linked folder, on the machine of its user.
 *
 * @extends ProjectCommand<ProjectResource>
 */
final readonly class AddProjectFolderAgentCommand extends ProjectCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
    ) {}
}
