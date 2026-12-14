<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\UpdateStorageOperation;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Models\Project;

#[Handles(UpdateStorageOperationCommand::class)]
final readonly class UpdateStorageOperationHandler extends CommandHandler
{
    /**
     * Records the work's progress on the project.
     */
    public function handle(UpdateStorageOperationCommand $command, Project $project, UpdateStorageOperationData $data): Project
    {
        $operation = $project->getOperation($command->operationId);

        $project->updateOperation($operation, $data);

        if ($data->status->is(StorageOperationStatus::Failed)) {
            foreach ($project->getCheckoutsOfOperation($command->operationId) as $checkout) {
                $checkout->fail($project);
            }
        }

        return $project;
    }
}
