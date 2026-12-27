<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\UpdateStorageOperation;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Jobs\StorageJob;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Generator;

#[Handles(UpdateStorageOperationCommand::class)]
final readonly class UpdateStorageOperationHandler extends CommandHandler
{
    /**
     * Records the work's progress on the project, and yields the jobs that fill a volume once it is made.
     *
     * @param  Project  $project
     * @param  StorageOperation  $operation
     * @param  UpdateStorageOperationData  $data
     * @return Generator<int, StorageJob, mixed, Project>
     */
    public function handle(
        Project $project,
        StorageOperation $operation,
        UpdateStorageOperationData $data,
    ): Generator {
        $project->updateOperation($operation, $data);

        yield from $project->fillJobsAfter($operation);

        return $project;
    }
}
