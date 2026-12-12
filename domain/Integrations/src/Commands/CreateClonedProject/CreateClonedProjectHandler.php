<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateClonedProject;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Integrations\Commands\UpdateRepositoryImport\UpdateRepositoryImportCommand;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Resources\RepositoryImportResource;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Generator;
use PhpOption\Some;

#[Handles(CreateClonedProjectCommand::class)]
final readonly class CreateClonedProjectHandler extends CommandHandler
{
    /**
     * Creates the project and records it on the import in one transaction, and gives back the import.
     *
     * @return Generator<int, AtomicCommandBatch, RepositoryImportResource, RepositoryImportResource>
     */
    public function handle(CreateClonedProjectCommand $command): Generator
    {
        return yield $this->atomic(self::stepsOf($command));
    }

    /**
     * Creates the project, then records it on the import as cloned.
     *
     * @return Generator<int, BusMessage, mixed, void>
     */
    private static function stepsOf(CreateClonedProjectCommand $command): Generator
    {
        $project = yield new CreateProjectCommand($command->authenticatedActorId, $command->data);

        $data = UpdateRepositoryImportData::from(['status' => RepositoryImportStatus::Cloned]);
        $projectId = new Some($project->id);

        yield new UpdateRepositoryImportCommand($command->importId, $data, $projectId);
    }
}
