<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\UpdateProjectLink;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;

/**
 * Confirms the folder a project's link reported, keeps its files, or cancels the report.
 *
 * @extends ProjectCommand<ProjectResource>
 */
#[PageCommand]
#[Policy(Project::class, Authorize::Update)]
final readonly class UpdateProjectLinkCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public UpdateProjectLinkData $data,
    ) {}
}
