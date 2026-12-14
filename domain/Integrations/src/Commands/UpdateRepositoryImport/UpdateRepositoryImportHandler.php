<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateRepositoryImport;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Enums\RepositoryImportStatus;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Projects\Commands\UpdateStorageOperation\UpdateStorageOperationCommand;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Enums\StorageOperationStatus;
use Generator;
use PhpOption\None;

#[Handles(UpdateRepositoryImportCommand::class)]
final readonly class UpdateRepositoryImportHandler extends CommandHandler
{
    /**
     * The import with its new status; the work that fills its project's volume ends with it, so a good clone's files are
     * ready.
     *
     * @param  RepositoryImport  $import
     * @param  UpdateRepositoryImportData  $data
     * @return Generator<int, UpdateStorageOperationCommand, mixed, RepositoryImport>
     */
    public function handle(RepositoryImport $import, UpdateRepositoryImportData $data): Generator
    {
        $import->updateWith($data);

        foreach ($import->fill_operation_id as $operationId) {
            yield new UpdateStorageOperationCommand($import->project_id->get(), $operationId, self::fillEndOf($data));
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
            'volume' => None::create(),
        ]);
    }
}
