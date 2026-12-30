<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Options\None;
use App\Engine\Settings\InstallationId;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Dto\ListedFolder;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectTransfer;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\FileLister;
use Domain\Projects\Support\TransferFiles;
use Override;

/**
 * Sends the files a transfer chose into a copy of the project's current files, with the machine's history when the owner
 * agreed to it, and checks they arrived as they are on the machine; the project then uses the copy, the files before stay.
 */
class SendProjectTransfer extends CopyFilesIntoVolume
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->waitForWriters(...),
            $this->makeVolume(...),
            $this->copyFiles(...),
            $this->compareFiles(...),
            $this->compareWithPreview(...),
            $this->fetchHistory(...),
            $this->writeFiles(...),
            $this->compareWithMachine(...),
        ];
    }

    /**
     * Refuses a copy whose files changed since the preview, so nothing the owner did not see is overwritten.
     */
    private function compareWithPreview(
        Project $project,
        StorageOperation $operation,
        FileLister $lister,
    ): StorageStepResultData {
        $listed = self::listedCopyOf($project, $operation, $lister);

        $transfer = self::transferOf($operation);

        $transfer->assertPreviewedAs($listed);

        return StorageStepResultData::nothing();
    }

    /**
     * Fetches the machine's history into the copy when the owner agreed to send it; nothing otherwise.
     */
    protected function fetchHistory(
        Project $project,
        StorageOperation $operation,
        TransferFiles $files,
        InstallationId $installationId,
    ): StorageStepResultData {
        $transfer = self::transferOf($operation);

        if (! $transfer->includes_history) {
            return StorageStepResultData::nothing();
        }

        if (! $files->fetchHistory($transfer->id, self::volumeOf($project, $operation, $installationId))) {
            throw ProjectRefused::transferHistoryRefused();
        }

        return StorageStepResultData::nothing();
    }

    /**
     * Writes the chosen files into the copy; written again after a stop halfway, as the same files.
     */
    protected function writeFiles(
        Project $project,
        StorageOperation $operation,
        TransferFiles $files,
        InstallationId $installationId,
    ): StorageStepResultData {
        $transfer = self::transferOf($operation);
        $volume = self::volumeOf($project, $operation, $installationId);

        if (! $files->apply($transfer->id, $volume)) {
            throw ProjectRefused::copyFailed();
        }

        return StorageStepResultData::nothing();
    }

    /**
     * Checks each chosen file arrived as it is on the machine, and gives the copy's facts once it did.
     */
    protected function compareWithMachine(
        Project $project,
        StorageOperation $operation,
        FileLister $lister,
        InstallationId $installationId,
        DockerService $docker,
    ): StorageStepResultData {
        $listed = self::listedCopyOf($project, $operation, $lister);

        $transfer = self::transferOf($operation);

        $transfer->assertArrivedIn($listed);

        return self::inspectionOf(self::volumeOf($project, $operation, $installationId), $docker);
    }

    /**
     * The files of the copy the operation makes.
     */
    private static function listedCopyOf(
        Project $project,
        StorageOperation $operation,
        FileLister $lister,
    ): ListedFolder {
        $storage = $project->getStorage($operation->storage_id);

        return $lister->listOf($storage->asResource(), None::create())->getOrThrow(ProjectRefused::copyFailed());
    }

    /**
     * The transfer the operation sends.
     */
    protected static function transferOf(StorageOperation $operation): ProjectTransfer
    {
        return $operation->allTransfers()->firstOrFail();
    }
}
