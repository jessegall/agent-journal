<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateRepositoryImport;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\ProjectsApi;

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

        $fillEnd = self::fillEndOf($data);

        foreach ($import->fill_operation_id as $operationId) {
            $this->projects->updateStorageOperation($import->project_id->get(), $operationId, $fillEnd);
        }

        return $import;
    }

    /**
     * How the work of filling the volume ended, by the import's status.
     */
    private static function fillEndOf(UpdateRepositoryImportData $data): UpdateStorageOperationData
    {
        $isCloned = $data->status->is(RepositoryImportStatus::Cloned);
        $status = $isCloned ? StorageOperationStatus::Done : StorageOperationStatus::Failed;

        return UpdateStorageOperationData::from([
            'status' => $status,
            'progress' => 1,
            'outcome' => $data->note,
            'result' => StorageStepResultData::nothing(),
        ]);
    }
}
