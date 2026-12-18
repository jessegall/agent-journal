<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateProjectLink;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;

/**
 * Gives a project a link that waits on a new one-time code, the code of the line the user runs in the project's folder.
 *
 * @extends ProjectCommand<ProjectResource>
 */
final readonly class CreateProjectLinkCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
    ) {}
}
