<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\UnlinkProjectStorage;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Resources\ProjectResource;

/**
 * Ends the journal's access to a project's folder without touching the files in it.
 *
 * @extends ProjectCommand<ProjectResource>
 */
#[PageCommand]
#[Policy(Project::class, Authorize::Update)]
final readonly class UnlinkProjectStorageCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        #[Child(ProjectStorage::class)]
        public string $storageId,
    ) {}
}
