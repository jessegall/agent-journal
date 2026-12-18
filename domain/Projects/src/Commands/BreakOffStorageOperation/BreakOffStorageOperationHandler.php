<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\BreakOffStorageOperation;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\BreakOffStorageOperationData;
use Domain\Projects\Models\Project;

#[Handles(BreakOffStorageOperationCommand::class)]
final readonly class BreakOffStorageOperationHandler extends CommandHandler
{
    /**
     * Records the broken-off try on the project's storage work, which ends as failed after too many.
     */
    public function handle(
        BreakOffStorageOperationCommand $command,
        Project $project,
        BreakOffStorageOperationData $data,
    ): Project {
        $operation = $project->getOperation($command->operationId);

        $project->breakOffOperation($operation, $data);

        return $project;
    }
}
