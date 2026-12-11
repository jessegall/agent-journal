<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\UpdateProjectLink;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Models\Project;

/**
 * Links a project to the folder its link script reported, with the one-time code the script was started with.
 */
final readonly class UpdateProjectLinkCommand extends ProjectCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Project::class)]
        public string $projectId,
        public UpdateProjectLinkData $data,
    ) {}
}
