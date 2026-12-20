<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\StopFolderAgents;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;

/**
 * Ends the work of agents on the server in the project's linked folder, and their key.
 *
 * @extends ProjectCommand<ProjectResource>
 */
final readonly class StopFolderAgentsCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
    ) {}
}
