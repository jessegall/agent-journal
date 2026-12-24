<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\SwitchProjectStorage;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Resources\ProjectStorageResource;

/**
 * Makes a moved or restored volume the project's current files; the place it used before stays until it is deleted.
 *
 * @extends ProjectCommand<ProjectStorageResource>
 */
#[PageCommand]
#[Policy(Project::class, Authorize::Update)]
final readonly class SwitchProjectStorageCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        #[Child(ProjectStorage::class)]
        public string $storageId,
    ) {}
}
