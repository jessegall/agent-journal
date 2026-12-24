<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ReconnectProjectStorage;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\ReconnectProjectStorageData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Resources\ProjectResource;

/**
 * Takes a project's folder again after it went missing or changed, at the same path or a new one.
 *
 * @extends ProjectCommand<ProjectResource>
 */
#[PageCommand]
#[Policy(Project::class, Authorize::Update)]
final readonly class ReconnectProjectStorageCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        #[Child(ProjectStorage::class)]
        public string $storageId,
        public ReconnectProjectStorageData $data,
    ) {}
}
