<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateRepositoryImport;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Commands\CreateClonedProject\CreateClonedProjectCommand;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Models\RepositoryImport;
use Generator;

#[Handles(UpdateRepositoryImportCommand::class)]
final readonly class UpdateRepositoryImportHandler extends CommandHandler
{
    /**
     * Updates the import with its new status and project. One that was cloned and has no project yet then becomes one.
     *
     * @return Generator<int, CreateClonedProjectCommand, mixed, RepositoryImport>
     */
    public function handle(
        UpdateRepositoryImportCommand $command,
        RepositoryImport $import,
        UpdateRepositoryImportData $data,
    ): Generator {
        $import->updateWith($data, $command->projectId);

        if ($import->awaitsProject()) {
            yield new CreateClonedProjectCommand($command->importId, $import->projectData());
        }

        return $import;
    }
}
