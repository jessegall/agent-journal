<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\UpdateStorageOperation;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;

#[Handles(UpdateStorageOperationCommand::class)]
final readonly class UpdateStorageOperationHandler extends CommandHandler
{
    /**
     * Records the work's progress on the project.
     */
    public function handle(
        Project $project,
        StorageOperation $operation,
        UpdateStorageOperationData $data,
    ): Project {
        $project->updateOperation($operation, $data);

        return $project;
    }
}
