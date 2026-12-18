<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\CreatedNotice;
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
#[MapInputName(SnakeCaseMapper::class)]
final class ProjectResource extends JournalResource implements CreatedNotice
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $name
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  bool  $dockerAllowed
     * @param  Option<string>  $joinedProjectId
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
     * @param  Collection<int, ProjectStorageResource>  $storages
     * @param  Collection<int, ProjectTransferResource>  $transfers
     * @param  Collection<int, ProjectStorageResource>  $volumeStorages
     * @param  Collection<int, ProjectCheckoutResource>  $workingCheckouts
     * @param  Collection<int, ProjectBackupResource>  $writtenBackups
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $name,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly bool $dockerAllowed,
        public readonly Option $joinedProjectId = new None(),
        public readonly Option $remote = new None(),
        #[DataCollectionOf(ProjectBackupResource::class)]
        public readonly Collection $backups = new Collection(),
        #[DataCollectionOf(ProjectCheckoutResource::class)]
        public readonly Collection $checkouts = new Collection(),
        #[DataCollectionOf(FolderDockerResource::class)]
        public readonly Collection $dockerStores = new Collection(),
        public readonly Option $folderStorage = new None(),
        #[DataCollectionOf(ProjectStorageResource::class)]
        public readonly Collection $folderStorages = new Collection(),
        #[DataCollectionOf(ProjectStorageResource::class)]
        public readonly Collection $foldersAwaitingAccess = new Collection(),
        public readonly Option $joinedProject = new None(),
        public readonly Option $lastBackup = new None(),
        public readonly Option $lastOperation = new None(),
        public readonly Option $link = new None(),
        public readonly Option $newestVolumeStorage = new None(),
        #[DataCollectionOf(StorageOperationResource::class)]
        public readonly Collection $operations = new Collection(),
        public readonly Option $preparingOperation = new None(),
        #[DataCollectionOf(ProjectStorageResource::class)]
        public readonly Collection $readySources = new Collection(),
        public readonly Option $runningBackup = new None(),
        #[DataCollectionOf(StorageOperationResource::class)]
        public readonly Collection $runningOperations = new Collection(),
        #[DataCollectionOf(ProjectStorageResource::class)]
        public readonly Collection $storages = new Collection(),
        #[DataCollectionOf(ProjectTransferResource::class)]
        public readonly Collection $transfers = new Collection(),
        #[DataCollectionOf(ProjectStorageResource::class)]
        public readonly Collection $volumeStorages = new Collection(),
        #[DataCollectionOf(ProjectCheckoutResource::class)]
        public readonly Collection $workingCheckouts = new Collection(),
        #[DataCollectionOf(ProjectBackupResource::class)]
        public readonly Collection $writtenBackups = new Collection(),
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
