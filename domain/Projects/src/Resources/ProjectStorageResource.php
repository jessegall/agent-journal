<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Options\Option;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StoragePurpose;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\StorageOperation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * A folder or volume that holds files of a project.
 */
#[Generated('resource-shapes')]
final class ProjectStorageResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  StorageType  $type
     * @param  string  $location
     * @param  string  $generation
     * @param  ProjectStorageStatus  $status
     * @param  Option<int>  $freeBytes
     * @param  Option<int>  $totalBytes
     * @param  Option<string>  $checkedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<VolumeInspectionData>  $volume
     * @param  Option<string>  $note
     * @param  Option<string>  $identity
     * @param  StoragePurpose  $purpose
     * @param  int  $format
     * @param  Collection<int, ProjectCheckoutResource>  $activeCheckouts
     * @param  Collection<int, StorageOperationResource>  $fills
     * @param  Collection<int, StorageOperationResource>  $makingOperations
     * @param  Collection<int, ProjectCheckoutResource>  $preparingCheckouts
     * @param  Collection<int, StorageOperationResource>  $repositoryPreparations
     * @param  Option<ProjectResource>  $root
     * @param  Collection<int, StorageOperationResource>  $runningFills
     * @param  Collection<int, StorageOperationResource>  $runningOperations
     * @param  Collection<int, StorageOperationResource>  $runningUnlinks
     * @param  Collection<int, ProjectBackupResource>  $testedBackups
     * @param  Collection<int, ProjectCheckoutResource>  $unsharedCheckouts
     * @param  Collection<int, StorageOperationResource>  $volumePreparations
     * @param  bool  $awaitsAccess
     */
    public function __construct(
        public readonly string $id,
        public readonly string $projectId,
        public readonly StorageType $type,
        public readonly string $location,
        public readonly string $generation,
        public readonly ProjectStorageStatus $status,
        public readonly Option $freeBytes,
        public readonly Option $totalBytes,
        public readonly Option $checkedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $volume,
        public readonly Option $note,
        public readonly Option $identity,
        public readonly StoragePurpose $purpose,
        public readonly int $format,
        #[RelatedResourceOf(ProjectCheckout::class)]
        #[DataCollectionOf(ProjectCheckoutResource::class)]
        public readonly Collection $activeCheckouts,
        #[RelatedResourceOf(StorageOperation::class)]
        #[DataCollectionOf(StorageOperationResource::class)]
        public readonly Collection $fills,
        #[RelatedResourceOf(StorageOperation::class)]
        #[DataCollectionOf(StorageOperationResource::class)]
        public readonly Collection $makingOperations,
        #[RelatedResourceOf(ProjectCheckout::class)]
        #[DataCollectionOf(ProjectCheckoutResource::class)]
        public readonly Collection $preparingCheckouts,
        #[RelatedResourceOf(StorageOperation::class)]
        #[DataCollectionOf(StorageOperationResource::class)]
        public readonly Collection $repositoryPreparations,
        #[RelatedResourceOf(Project::class)]
        public readonly Option $root,
        #[RelatedResourceOf(StorageOperation::class)]
        #[DataCollectionOf(StorageOperationResource::class)]
        public readonly Collection $runningFills,
        #[RelatedResourceOf(StorageOperation::class)]
        #[DataCollectionOf(StorageOperationResource::class)]
        public readonly Collection $runningOperations,
        #[RelatedResourceOf(StorageOperation::class)]
        #[DataCollectionOf(StorageOperationResource::class)]
        public readonly Collection $runningUnlinks,
        #[RelatedResourceOf(ProjectBackup::class)]
        #[DataCollectionOf(ProjectBackupResource::class)]
        public readonly Collection $testedBackups,
        #[RelatedResourceOf(ProjectCheckout::class)]
        #[DataCollectionOf(ProjectCheckoutResource::class)]
        public readonly Collection $unsharedCheckouts,
        #[RelatedResourceOf(StorageOperation::class)]
        #[DataCollectionOf(StorageOperationResource::class)]
        public readonly Collection $volumePreparations,
        public readonly bool $awaitsAccess,
    ) {}
}
