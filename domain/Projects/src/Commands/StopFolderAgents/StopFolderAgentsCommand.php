<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\StopFolderAgents;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\ShownLinkData;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;

/**
 * Ends the work of agents on the server in the project's linked folder, and their key.
 *
 * @extends ProjectCommand<ProjectResource>
 */
#[PageCommand]
#[Policy(Project::class, Authorize::Update)]
final readonly class StopFolderAgentsCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public ShownLinkData $data,
    ) {}
}
