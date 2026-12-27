<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Projects\Contracts\ImportOperation;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectTransfer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * A piece of work on storage.
 */
#[Generated('resource-shapes')]
final class StorageOperationResource extends JournalResource implements ImportOperation
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  string  $storageId
     * @param  Option<string>  $sourceId
     * @param  Option<string>  $starterActorId
     * @param  StorageOperationType  $type
     * @param  string  $generation
     * @param  int  $progress
     * @param  StorageOperationStatus  $status
     * @param  Option<string>  $outcome
     * @param  int  $reservedBytes
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<StorageContentsData>  $agreedFiles
     * @param  int  $failedTries
     * @param  Collection<int, ProjectBackupResource>  $backups
     * @param  Collection<int, ProjectCheckoutResource>  $checkouts
     * @param  Collection<int, ProjectBackupResource>  $restoredBackups
     * @param  Option<ProjectResource>  $root
     * @param  Collection<int, ProjectTransferResource>  $transfers
     */
    public function __construct(
        public readonly string $id,
        public readonly string $projectId,
        public readonly string $storageId,
        public readonly Option $sourceId,
        public readonly Option $starterActorId,
        public readonly StorageOperationType $type,
        public readonly string $generation,
        public readonly int $progress,
        public readonly StorageOperationStatus $status,
        public readonly Option $outcome,
        public readonly int $reservedBytes,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $agreedFiles,
        public readonly int $failedTries,
        #[RelatedResourceOf(ProjectBackup::class)]
        #[DataCollectionOf(ProjectBackupResource::class)]
        public readonly Collection $backups,
        #[RelatedResourceOf(ProjectCheckout::class)]
        #[DataCollectionOf(ProjectCheckoutResource::class)]
        public readonly Collection $checkouts,
        #[RelatedResourceOf(ProjectBackup::class)]
        #[DataCollectionOf(ProjectBackupResource::class)]
        public readonly Collection $restoredBackups,
        #[RelatedResourceOf(Project::class)]
        public readonly Option $root,
        #[RelatedResourceOf(ProjectTransfer::class)]
        #[DataCollectionOf(ProjectTransferResource::class)]
        public readonly Collection $transfers,
    ) {}
}
