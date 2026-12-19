<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateRepositoryImport;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Projects\Contracts\ProjectsApi;

#[Handles(UpdateRepositoryImportCommand::class)]
final readonly class UpdateRepositoryImportHandler extends CommandHandler
{
    public function __construct(private ProjectsApi $projects) {}

    /**
     * The import with its new status; the work that fills its project's volume ends with it, so a good clone's files are
     * ready.
     */
    public function handle(RepositoryImport $import, UpdateRepositoryImportData $data): RepositoryImport
    {
        $import->updateWith($data);

        foreach ($import->fill_operation_id as $operationId) {
            $this->endFill($import->project_id->get(), $operationId, $data);
        }

        return $import;
    }

    /**
     * Ends the work of filling the project's volume as the import ended.
     */
    private function endFill(string $projectId, string $operationId, UpdateRepositoryImportData $data): void
    {
        match ($data->status) {
            RepositoryImportStatus::Cloned => $this->projects->completeImport($projectId, $operationId),
            RepositoryImportStatus::Failed => $this->projects->failImport($projectId, $operationId, $data->note),
            RepositoryImportStatus::Waiting => null,
        };
    }
}
