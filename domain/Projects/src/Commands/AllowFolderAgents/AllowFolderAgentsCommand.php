<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\AllowFolderAgents;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;

/**
 * Lets agents on the server work in the project's linked folder, and gives them a new key.
 *
 * @extends ProjectCommand<ProjectResource>
 */
final readonly class AllowFolderAgentsCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
    ) {}
}
