<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\BreakOffStorageOperation;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\BreakOffStorageOperationData;
use Domain\Projects\Jobs\StorageJob;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Generator;

#[Handles(BreakOffStorageOperationCommand::class)]
final readonly class BreakOffStorageOperationHandler extends CommandHandler
{
    /**
     * Records the broken-off try on the project's storage work, which ends as failed after too many, and yields the
     * jobs that waited for it.
     *
     * @param  Project  $project
     * @param  StorageOperation  $operation
     * @param  BreakOffStorageOperationData  $data
     * @return Generator<int, StorageJob, mixed, Project>
     */
    public function handle(
        Project $project,
        StorageOperation $operation,
        BreakOffStorageOperationData $data,
    ): Generator {
        $project->breakOffOperation($operation, $data);

        yield from $project->jobsAfter($operation);

        return $project;
    }
}
