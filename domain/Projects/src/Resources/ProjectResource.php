<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Projects\Models\FolderDocker;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Models\ProjectTransfer;
use Domain\Projects\Models\StorageLock;
use Domain\Projects\Models\StorageOperation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A project as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ProjectResource extends JournalResource implements CreatedNotice
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $joinedProjectId
     * @param  int  $number
     * @param  string  $name
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  bool  $dockerAllowed
     * @param  Option<string>  $remote
     * @param  Collection<int, ProjectBackupResource>  $backups
     * @param  Collection<int, ProjectCheckoutResource>  $checkouts
     * @param  Collection<int, FolderDockerResource>  $dockerStores
     * @param  Option<ProjectStorageResource>  $folderStorage
     * @param  Collection<int, ProjectStorageResource>  $folderStorages
     * @param  Collection<int, ProjectStorageResource>  $foldersAwaitingAccess
     * @param  Option<ProjectResource>  $joinedProject
     * @param  Option<ProjectBackupResource>  $lastBackup
     * @param  Option<StorageOperationResource>  $lastOperation
     * @param  Option<ProjectLinkResource>  $link
     * @param  Option<ProjectStorageResource>  $newestVolumeStorage
     * @param  Collection<int, StorageOperationResource>  $operations
     * @param  Option<StorageOperationResource>  $preparingOperation
     * @param  Collection<int, ProjectStorageResource>  $readySources
     * @param  Option<StorageOperationResource>  $runningBackup
     * @param  Collection<int, StorageOperationResource>  $runningOperations
     * @param  Collection<int, StorageLockResource>  $storageLocks
     * @param  Collection<int, ProjectStorageResource>  $storages
     * @param  Collection<int, ProjectTransferResource>  $transfers
     * @param  Collection<int, ProjectStorageResource>  $volumeStorages
     * @param  Collection<int, ProjectCheckoutResource>  $workingCheckouts
     * @param  Collection<int, ProjectBackupResource>  $writtenBackups
     * @param  bool  $isPublishable
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly Option $joinedProjectId,
        public readonly int $number,
        public readonly string $name,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly bool $dockerAllowed,
        public readonly Option $remote,
        #[RelatedResourceOf(ProjectBackup::class)]
        #[DataCollectionOf(ProjectBackupResource::class)]
        public readonly Collection $backups,
        #[RelatedResourceOf(ProjectCheckout::class)]
        #[DataCollectionOf(ProjectCheckoutResource::class)]
        public readonly Collection $checkouts,
        #[RelatedResourceOf(FolderDocker::class)]
        #[DataCollectionOf(FolderDockerResource::class)]
        public readonly Collection $dockerStores,
        #[RelatedResourceOf(ProjectStorage::class)]
        public readonly Option $folderStorage,
        #[RelatedResourceOf(ProjectStorage::class)]
        #[DataCollectionOf(ProjectStorageResource::class)]
        public readonly Collection $folderStorages,
        #[RelatedResourceOf(ProjectStorage::class)]
        #[DataCollectionOf(ProjectStorageResource::class)]
        public readonly Collection $foldersAwaitingAccess,
        #[RelatedResourceOf(Project::class)]
        public readonly Option $joinedProject,
        #[RelatedResourceOf(ProjectBackup::class)]
        public readonly Option $lastBackup,
        #[RelatedResourceOf(StorageOperation::class)]
        public readonly Option $lastOperation,
        #[RelatedResourceOf(ProjectLink::class)]
        public readonly Option $link,
        #[RelatedResourceOf(ProjectStorage::class)]
        public readonly Option $newestVolumeStorage,
        #[RelatedResourceOf(StorageOperation::class)]
        #[DataCollectionOf(StorageOperationResource::class)]
        public readonly Collection $operations,
        #[RelatedResourceOf(StorageOperation::class)]
        public readonly Option $preparingOperation,
        #[RelatedResourceOf(ProjectStorage::class)]
        #[DataCollectionOf(ProjectStorageResource::class)]
        public readonly Collection $readySources,
        #[RelatedResourceOf(StorageOperation::class)]
        public readonly Option $runningBackup,
        #[RelatedResourceOf(StorageOperation::class)]
        #[DataCollectionOf(StorageOperationResource::class)]
        public readonly Collection $runningOperations,
        #[RelatedResourceOf(StorageLock::class)]
        #[DataCollectionOf(StorageLockResource::class)]
        public readonly Collection $storageLocks,
        #[RelatedResourceOf(ProjectStorage::class)]
        #[DataCollectionOf(ProjectStorageResource::class)]
        public readonly Collection $storages,
        #[RelatedResourceOf(ProjectTransfer::class)]
        #[DataCollectionOf(ProjectTransferResource::class)]
        public readonly Collection $transfers,
        #[RelatedResourceOf(ProjectStorage::class)]
        #[DataCollectionOf(ProjectStorageResource::class)]
        public readonly Collection $volumeStorages,
        #[RelatedResourceOf(ProjectCheckout::class)]
        #[DataCollectionOf(ProjectCheckoutResource::class)]
        public readonly Collection $workingCheckouts,
        #[RelatedResourceOf(ProjectBackup::class)]
        #[DataCollectionOf(ProjectBackupResource::class)]
        public readonly Collection $writtenBackups,
        public readonly bool $isPublishable = false,
    ) {}

    /**
     * What the user reads once the project is created.
     */
    #[Override]
    public function createdNotice(): string
    {
        return __('projects.resource.created_notice', ['number' => $this->number]);
    }

    /**
     * What the user reads once the project's link line is ready.
     */
    public function linkLineNotice(): string
    {
        return __('projects.resource.link_line_notice', ['number' => $this->number]);
    }
}
