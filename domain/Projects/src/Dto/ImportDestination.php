<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Domain\Projects\Enums\ImportDestinationStatus;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Resources\ProjectStorageResource;
use Domain\Projects\Resources\StorageOperationResource;

/**
 * The volume one try of an import fills: where it stands, where it lies, and why its work failed when it did.
 */
final class ImportDestination extends JournalDto
{
    /**
     * @param  ImportDestinationStatus  $status
     * @param  string  $location
     * @param  Option<string>  $outcome
     */
    public function __construct(
        public readonly ImportDestinationStatus $status,
        public readonly string $location,
        public readonly Option $outcome,
    ) {}

    /**
     * The destination of the work that fills the storage.
     */
    public static function of(StorageOperationResource $fill, ProjectStorageResource $storage): self
    {
        return new self(self::statusOf($fill, $storage), $storage->location, $fill->outcome);
    }

    /**
     * Whether the volume is still being made.
     */
    public function isPreparing(): bool
    {
        return $this->status->is(ImportDestinationStatus::Preparing);
    }

    /**
     * Whether the work that fills the storage failed.
     */
    public function hasFailed(): bool
    {
        return $this->status->is(ImportDestinationStatus::Failed);
    }

    /**
     * Failed once its work failed, waiting once the volume is made, and preparing before.
     */
    private static function statusOf(
        StorageOperationResource $fill,
        ProjectStorageResource $storage,
    ): ImportDestinationStatus {
        if ($fill->status->is(StorageOperationStatus::Failed)) {
            return ImportDestinationStatus::Failed;
        }

        if ($storage->status->is(ProjectStorageStatus::WaitingForFiles)) {
            return ImportDestinationStatus::WaitingForFiles;
        }

        return ImportDestinationStatus::Preparing;
    }
}
