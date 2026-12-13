<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateStorageOperation;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\CreateStorageOperationData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;

#[Handles(CreateStorageOperationCommand::class)]
final readonly class CreateStorageOperationHandler extends CommandHandler
{
    /**
     * The operation the other domain ends with UpdateStorageOperation.
     */
    public function handle(Project $project, CreateStorageOperationData $data): StorageOperation
    {
        return $project->createOutsideOperation($data->type);
    }
}
