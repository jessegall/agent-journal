<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\BreakOffStorageOperation;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\BreakOffStorageOperationData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;

#[Handles(BreakOffStorageOperationCommand::class)]
final readonly class BreakOffStorageOperationHandler extends CommandHandler
{
    /**
     * Records the broken-off try on the project's storage work, which ends as failed after too many.
     */
    public function handle(
        Project $project,
        StorageOperation $operation,
        BreakOffStorageOperationData $data,
    ): Project {
        $project->breakOffOperation($operation, $data);

        return $project;
    }
}
