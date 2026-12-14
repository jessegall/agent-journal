<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Docker\Data\VolumeInspectionData;
use Domain\Projects\Dtos\ListedFolder;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectTransfer;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\FileLister;
use Domain\Projects\Support\TransferApplier;
use Illuminate\Container\Container;
use Override;
use PhpOption\None;
use PhpOption\Option;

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
     *
     * @param  Project  $project
     * @param  StorageOperation  $operation
     * @return Option<VolumeInspectionData>
     */
    private function compareWithPreview(Project $project, StorageOperation $operation): Option
    {
        $listed = self::listedCopyOf($project, $operation);

        self::transferOf($project, $operation)->assertPreviewedAs($listed);

        return None::create();
    }

    /**
     * Fetches the machine's history into the copy when the owner agreed to send it; nothing otherwise.
     *
     * @param  Project  $project
     * @param  StorageOperation  $operation
     * @return Option<VolumeInspectionData>
     */
    protected function fetchHistory(Project $project, StorageOperation $operation): Option
    {
        $transfer = self::transferOf($project, $operation);

        if (! $transfer->includes_history) {
            return None::create();
        }

        if (! self::applier()->fetchHistory($transfer->id, self::volumeOf($project, $operation))) {
            throw ProjectRefused::transferHistoryRefused();
        }

        return None::create();
    }

    /**
     * Writes the chosen files into the copy; written again after a stop halfway, as the same files.
     *
     * @param  Project  $project
     * @param  StorageOperation  $operation
     * @return Option<VolumeInspectionData>
     */
    protected function writeFiles(Project $project, StorageOperation $operation): Option
    {
        $transfer = self::transferOf($project, $operation);
        $volume = self::volumeOf($project, $operation);

        if (! self::applier()->apply($transfer->id, $volume)) {
            throw ProjectRefused::copyFailed();
        }

        return None::create();
    }

    /**
     * Checks each chosen file arrived as it is on the machine, and gives the copy's facts once it did.
     *
     * @param  Project  $project
     * @param  StorageOperation  $operation
     * @return Option<VolumeInspectionData>
     */
    protected function compareWithMachine(Project $project, StorageOperation $operation): Option
    {
        $listed = self::listedCopyOf($project, $operation);

        self::transferOf($project, $operation)->assertArrivedIn($listed);

        return self::inspectionOf(self::volumeOf($project, $operation));
    }

    /**
     * The files of the copy the operation makes.
     */
    private static function listedCopyOf(Project $project, StorageOperation $operation): ListedFolder
    {
        $storage = $project->getStorage($operation->storage_id);

        return self::lister()->listOf($storage, None::create())->getOrThrow(ProjectRefused::copyFailed());
    }

    /**
     * The transfer the operation sends.
     */
    protected static function transferOf(Project $project, StorageOperation $operation): ProjectTransfer
    {
        return $project->getTransfersOfOperation($operation->id)->firstOrFail();
    }

    /**
     * The class that lists a storage's files.
     */
    private static function lister(): FileLister
    {
        return Container::getInstance()->make(FileLister::class);
    }

    /**
     * The class that writes a transfer's files into a volume.
     */
    protected static function applier(): TransferApplier
    {
        return Container::getInstance()->make(TransferApplier::class);
    }
}
