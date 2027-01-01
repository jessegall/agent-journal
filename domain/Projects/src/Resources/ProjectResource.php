<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Dto\KnownMachine;
use Domain\Projects\Dto\ProjectSource;
use Domain\Projects\Enums\ImportStatus;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Enums\TestsRunOn;
use Domain\Projects\Models\FolderDocker;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Models\ProjectFolderAgent;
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
use Spatie\LaravelData\Optional;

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
     * @param  string  $shortName
     * @param  Option<string>  $branch
     * @param  list<string>  $alsoSend
     * @param  TestsRunOn  $testsRunOn
     * @param  Option<Collection<int, ProjectBackupResource>>  $backups
     * @param  Option<Collection<int, ProjectCheckoutResource>>  $checkouts
     * @param  Option<Collection<int, FolderDockerResource>>  $dockerStores
     * @param  Option<Collection<int, ProjectFolderAgentResource>>  $folderAgents
     * @param  Option<ProjectStorageResource>  $folderStorage
     * @param  Option<Collection<int, ProjectStorageResource>>  $folderStorages
     * @param  Option<Collection<int, ProjectStorageResource>>  $foldersAwaitingAccess
     * @param  Option<ProjectResource>  $joinedProject
     * @param  Option<Collection<int, ProjectResource>>  $joinedProjects
     * @param  Option<ProjectBackupResource>  $lastBackup
     * @param  Option<StorageOperationResource>  $lastFill
     * @param  Option<StorageOperationResource>  $lastOperation
     * @param  Option<ProjectLinkResource>|Optional  $link
     * @param  Option<Collection<int, ProjectLinkResource>>  $links
     * @param  Option<ProjectStorageResource>|Optional  $newestVolumeStorage
     * @param  Option<Collection<int, StorageOperationResource>>  $operations
     * @param  Option<StorageOperationResource>  $preparingOperation
     * @param  Option<Collection<int, ProjectStorageResource>>  $readySources
     * @param  Option<Collection<int, ProjectBackupResource>>  $recentBackups
     * @param  Option<Collection<int, ProjectCheckoutResource>>  $recentCopies
     * @param  Option<Collection<int, StorageOperationResource>>  $recentMoves
     * @param  Option<Collection<int, ProjectTransferResource>>  $recentTransfers
     * @param  Option<Collection<int, ProjectStorageResource>>  $repositoryStorages
     * @param  Option<StorageOperationResource>  $runningBackup
     * @param  Option<Collection<int, StorageOperationResource>>  $runningOperations
     * @param  Option<Collection<int, StorageLockResource>>  $storageLocks
     * @param  Option<Collection<int, ProjectStorageResource>>  $storages
     * @param  Option<Collection<int, ProjectTransferResource>>  $transfers
     * @param  Option<Collection<int, ProjectStorageResource>>  $volumeStorages
     * @param  Option<Collection<int, ProjectCheckoutResource>>  $workingCheckouts
     * @param  Option<Collection<int, ProjectBackupResource>>  $writtenBackups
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
        public readonly string $shortName,
        public readonly Option $branch,
        public readonly array $alsoSend,
        public readonly TestsRunOn $testsRunOn,
        #[RelatedResourceOf(ProjectBackup::class)]
        public readonly Option $backups,
        #[RelatedResourceOf(ProjectCheckout::class)]
        public readonly Option $checkouts,
        #[RelatedResourceOf(FolderDocker::class)]
        public readonly Option $dockerStores,
        #[RelatedResourceOf(ProjectFolderAgent::class)]
        public readonly Option $folderAgents,
        #[RelatedResourceOf(ProjectStorage::class)]
        public readonly Option $folderStorage,
        #[RelatedResourceOf(ProjectStorage::class)]
        public readonly Option $folderStorages,
        #[RelatedResourceOf(ProjectStorage::class)]
        public readonly Option $foldersAwaitingAccess,
        #[RelatedResourceOf(Project::class)]
        public readonly Option $joinedProject,
        #[RelatedResourceOf(Project::class)]
        public readonly Option $joinedProjects,
        #[RelatedResourceOf(ProjectBackup::class)]
        public readonly Option $lastBackup,
        #[RelatedResourceOf(StorageOperation::class)]
        public readonly Option $lastFill,
        #[RelatedResourceOf(StorageOperation::class)]
        public readonly Option $lastOperation,
        #[RelatedResourceOf(ProjectLink::class)]
        public readonly Option|Optional $link,
        #[RelatedResourceOf(ProjectLink::class)]
        public readonly Option $links,
        #[RelatedResourceOf(ProjectStorage::class)]
        public readonly Option|Optional $newestVolumeStorage,
        #[RelatedResourceOf(StorageOperation::class)]
        public readonly Option $operations,
        #[RelatedResourceOf(StorageOperation::class)]
        public readonly Option $preparingOperation,
        #[RelatedResourceOf(ProjectStorage::class)]
        public readonly Option $readySources,
        #[RelatedResourceOf(ProjectBackup::class)]
        public readonly Option $recentBackups,
        #[RelatedResourceOf(ProjectCheckout::class)]
        public readonly Option $recentCopies,
        #[RelatedResourceOf(StorageOperation::class)]
        public readonly Option $recentMoves,
        #[RelatedResourceOf(ProjectTransfer::class)]
        public readonly Option $recentTransfers,
        #[RelatedResourceOf(ProjectStorage::class)]
        public readonly Option $repositoryStorages,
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
        public readonly Option $folderLocation = new None(),
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linkedFolder(): Option
    {
        return $this->selectedLink()->flatMap(static fn (ProjectLinkResource $link): Option => $link->folder);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keyUser(): string
    {
        return $this->selectedLink()->flatMap(static fn (ProjectLinkResource $link): Option => $link->linkedById)
            ->getOrElse($this->actorId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isLinkedTo(
        string $folder,
        string $userId,
        Option $machineName = new None(),
        Option $machineMark = new None(),
    ): bool {
        $machine = new KnownMachine($machineName, $machineMark);

        return $this->links->getOrThrow(RelationNotSelected::named('links'))->contains(
            fn (ProjectLinkResource $link): bool => $link->folder->isSameAs(new Some($folder))
                && $link->linkedById->getOrElse($this->actorId) === $userId
                && new KnownMachine($link->machine, $link->machineMark)->isSameAs($machine),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function copyState(): string
    {
        if ($this->newestVolumeStorage instanceof Optional) {
            throw RelationNotSelected::named('newestVolumeStorage');
        }

        return $this->newestVolumeStorage
            ->map(static fn (ProjectStorageResource $storage): string => $storage->status->label())
            ->getOrElse(__('projects.resource.no_copy'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isPublishable(): bool
    {
        return $this->repositoryVolume()->isDefined()
            && $this->anyRemote()->isEmpty()
            && $this->linkedFolder()->isEmpty();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function repositoryAddress(): Option
    {
        return $this->anyRemote()->flatMap(ProjectSource::cloneAddressOf(...));
    }

    /**
     * The remote its linked folder reported, or the one it was cloned from.
     *
     * @return Option<string>
     */
    private function anyRemote(): Option
    {
        return $this->selectedLink()
            ->flatMap(static fn (ProjectLinkResource $link): Option => $link->remote)
            ->orElse($this->remote);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function repositoryVolume(): Option
    {
        $sources = $this->readySources->getOrThrow(RelationNotSelected::named('readySources'));

        return Option::fromValue($sources->first())
            ->filter(static fn (ProjectStorageResource $source): bool => $source->type->is(StorageType::Volume))
            ->map(static fn (ProjectStorageResource $source): string => $source->location);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function checkout(): ProjectCheckoutResource
    {
        return $this->checkouts->getOrThrow(RelationNotSelected::named('checkouts'))->firstOrFail();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openCheckouts(): array
    {
        return $this->workingCheckouts->getOrThrow(RelationNotSelected::named('workingCheckouts'))->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function importStatusOf(string $fillId): ImportStatus
    {
        $fills = $this->operations->getOrThrow(RelationNotSelected::named('operations'));
        $storages = $this->storages->getOrThrow(RelationNotSelected::named('storages'));
        $fill = $fills->firstOrFail('id', $fillId);

        return ImportStatus::of($fill->status, $storages->firstOrFail('id', $fill->storageId)->status);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function transferById(string $transferId): Option
    {
        $transfers = $this->transfers->getOrThrow(RelationNotSelected::named('transfers'));

        return Option::fromValue($transfers->firstWhere('id', $transferId));
    }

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

    /**
     * The link with a folder on a user's machine, none while it has none; refused when it was not selected.
     *
     * @return Option<ProjectLinkResource>
     */
    private function selectedLink(): Option
    {
        if ($this->link instanceof Optional) {
            throw RelationNotSelected::named('link');
        }

        return $this->link;
    }
}
