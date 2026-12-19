<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Projects\Contracts\ProjectContract;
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
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A project as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ProjectResource extends JournalResource implements CreatedNotice, ProjectContract
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $joinedProjectId
     * @param  int  $number
     * @param  string  $name
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  bool  $isDockerAllowed
     * @param  Option<string>  $remote
     * @param  Option<Collection<int, ProjectBackupResource>>  $backups
     * @param  Option<Collection<int, ProjectCheckoutResource>>  $checkouts
     * @param  Option<Collection<int, FolderDockerResource>>  $dockerStores
     * @param  Option<ProjectStorageResource>  $folderStorage
     * @param  Option<Collection<int, ProjectStorageResource>>  $folderStorages
     * @param  Option<Collection<int, ProjectStorageResource>>  $foldersAwaitingAccess
     * @param  Option<ProjectResource>  $joinedProject
     * @param  Option<ProjectBackupResource>  $lastBackup
     * @param  Option<StorageOperationResource>  $lastOperation
     * @param  Option<ProjectLinkResource>  $link
     * @param  Option<ProjectStorageResource>  $newestVolumeStorage
     * @param  Option<Collection<int, StorageOperationResource>>  $operations
     * @param  Option<StorageOperationResource>  $preparingOperation
     * @param  Option<Collection<int, ProjectStorageResource>>  $readySources
     * @param  Option<StorageOperationResource>  $runningBackup
     * @param  Option<Collection<int, StorageOperationResource>>  $runningOperations
     * @param  Option<Collection<int, StorageLockResource>>  $storageLocks
     * @param  Option<Collection<int, ProjectStorageResource>>  $storages
     * @param  Option<Collection<int, ProjectTransferResource>>  $transfers
     * @param  Option<Collection<int, ProjectStorageResource>>  $volumeStorages
     * @param  Option<Collection<int, ProjectCheckoutResource>>  $workingCheckouts
     * @param  Option<Collection<int, ProjectBackupResource>>  $writtenBackups
     * @param  bool  $isPublishable
     * @param  Option<string>  $repositoryVolume
     * @param  Option<string>  $folderLocation
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $joinedProjectId,
        public readonly int $number,
        public readonly string $name,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly bool $isDockerAllowed,
        public readonly Option $remote,
        #[RelatedResourceOf(ProjectBackup::class)]
        public readonly Option $backups,
        #[RelatedResourceOf(ProjectCheckout::class)]
        public readonly Option $checkouts,
        #[RelatedResourceOf(FolderDocker::class)]
        public readonly Option $dockerStores,
        #[RelatedResourceOf(ProjectStorage::class)]
        public readonly Option $folderStorage,
        #[RelatedResourceOf(ProjectStorage::class)]
        public readonly Option $folderStorages,
        #[RelatedResourceOf(ProjectStorage::class)]
        public readonly Option $foldersAwaitingAccess,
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
        public readonly Option $operations,
        #[RelatedResourceOf(StorageOperation::class)]
        public readonly Option $preparingOperation,
        #[RelatedResourceOf(ProjectStorage::class)]
        public readonly Option $readySources,
        #[RelatedResourceOf(StorageOperation::class)]
        public readonly Option $runningBackup,
        #[RelatedResourceOf(StorageOperation::class)]
        public readonly Option $runningOperations,
        #[RelatedResourceOf(StorageLock::class)]
        public readonly Option $storageLocks,
        #[RelatedResourceOf(ProjectStorage::class)]
        public readonly Option $storages,
        #[RelatedResourceOf(ProjectTransfer::class)]
        public readonly Option $transfers,
        #[RelatedResourceOf(ProjectStorage::class)]
        public readonly Option $volumeStorages,
        #[RelatedResourceOf(ProjectCheckout::class)]
        public readonly Option $workingCheckouts,
        #[RelatedResourceOf(ProjectBackup::class)]
        public readonly Option $writtenBackups,
        public readonly bool $isPublishable = false,
        public readonly Option $repositoryVolume = new None(),
        public readonly Option $folderLocation = new None(),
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
