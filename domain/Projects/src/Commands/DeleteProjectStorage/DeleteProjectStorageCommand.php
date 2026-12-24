<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteProjectStorage;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\DeleteProjectStorageData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Resources\StorageOperationResource;

/**
 * Deletes a separate copy or volume of a project, with exactly the contents its owner saw and agreed to lose.
 *
 * @extends ProjectCommand<StorageOperationResource>
 */
#[PageCommand]
#[Policy(Project::class, Authorize::Update)]
final readonly class DeleteProjectStorageCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        #[Child(ProjectStorage::class)]
        public string $storageId,
        public DeleteProjectStorageData $data,
    ) {}
}
