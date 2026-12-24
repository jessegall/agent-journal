<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Docker\Dto\VolumeReservation;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\RootModel;
use App\Engine\Domains\TransactionLock;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Http\Attributes\Dialog;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\AddressedRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Comments\Attributes\TakesComments;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Projects\Data\ApplyProjectTransferData;
use Domain\Projects\Data\BreakOffStorageOperationData;
use Domain\Projects\Data\ChangeProjectDockerData;
use Domain\Projects\Data\CloneProjectRepositoryData;
use Domain\Projects\Data\ConnectProjectFolderData;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\CreateProjectTransferData;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Data\DeleteProjectStorageData;
use Domain\Projects\Data\DockerStoreFolderData;
use Domain\Projects\Data\LeftoverBackupData;
use Domain\Projects\Data\LeftoverVolumeData;
use Domain\Projects\Data\LinkProjectFolderData;
use Domain\Projects\Data\MoveProjectStorageData;
use Domain\Projects\Data\ProjectActionsData;
use Domain\Projects\Data\ProjectListItemData;
use Domain\Projects\Data\ProjectPageData;
use Domain\Projects\Data\ProjectReaderData;
use Domain\Projects\Data\ReconnectProjectStorageData;
use Domain\Projects\Data\RecordStorageInspectionData;
use Domain\Projects\Data\ReserveVolumeData;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Dto\CreateProjectLeftoverData;
use Domain\Projects\Dto\CreateProjectStorageData;
use Domain\Projects\Dto\CreateStorageOperationData;
use Domain\Projects\Dto\DockerWriter;
use Domain\Projects\Dto\HostFolderAvailability;
use Domain\Projects\Dto\ImportDestination;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Dto\ProjectSource;
use Domain\Projects\Enums\DockerAction;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectLinkChoice;
use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Enums\ProjectState;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Enums\StoragePurpose;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Events\ProjectCreated;
use Domain\Projects\Events\ProjectDeleted;
use Domain\Projects\Events\ProjectDockerAccessChanged;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Events\ProjectFolderLinked;
use Domain\Projects\Events\ProjectUpdated;
use Domain\Projects\Events\StorageLockEvent;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Http\Controllers\ShowProjectLinkScriptController;
use Domain\Projects\Http\Dialogs\CloneRepositoryDialog;
use Domain\Projects\Http\Dialogs\DeleteProjectDialog;
use Domain\Projects\Http\Dialogs\GetFilesDialog;
use Domain\Projects\Http\Dialogs\ProjectDockerDialog;
use Domain\Projects\Http\Dialogs\SendFilesDialog;
use Domain\Projects\Models\Concerns\Api\ProjectRelationApi;
use Domain\Projects\Resources\ProjectResource;
use Domain\Projects\Support\ProjectLetters;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * A codebase the journal works in: its name and the folder it lives in on the host. The root of the Projects domain.
 *
 * @implements ApiRecordProvider<ProjectResource>
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $is_docker_allowed
 * @property string|null $joined_project_id
 * @property \App\Engine\Options\ClearableOption<string> $remote
 * @property string $short_name
 * @property \App\Engine\Options\ClearableOption<string> $branch
 * @property-read Collection<int, \Domain\Projects\Models\ProjectBackup> $backups
 * @property-read int|null $backups_count
 * @property-read Collection<int, \Domain\Projects\Models\ProjectCheckout> $checkouts
 * @property-read int|null $checkouts_count
 * @property-read Collection<int, \Domain\Projects\Models\FolderDocker> $dockerStores
 * @property-read int|null $docker_stores_count
 * @property-read Collection<int, \Domain\Projects\Models\ProjectFolderAgent> $folderAgents
 * @property-read int|null $folder_agents_count
 * @property-read \Domain\Projects\Models\ProjectStorage|null $folderStorage
 * @property-read Collection<int, \Domain\Projects\Models\ProjectStorage> $folderStorages
 * @property-read int|null $folder_storages_count
 * @property-read Collection<int, \Domain\Projects\Models\ProjectStorage> $foldersAwaitingAccess
 * @property-read int|null $folders_awaiting_access_count
 * @property-read Project|null $joinedProject
 * @property-read \Domain\Projects\Models\ProjectBackup|null $lastBackup
 * @property-read \Domain\Projects\Models\StorageOperation|null $lastOperation
 * @property-read \Domain\Projects\Models\ProjectLink|null $link
 * @property-read \Domain\Projects\Models\ProjectStorage|null $newestVolumeStorage
 * @property-read Collection<int, \Domain\Projects\Models\StorageOperation> $operations
 * @property-read int|null $operations_count
 * @property-read \Domain\Projects\Models\StorageOperation|null $preparingOperation
 * @property-read Collection<int, \Domain\Projects\Models\ProjectStorage> $readySources
 * @property-read int|null $ready_sources_count
 * @property-read Collection<int, \Domain\Projects\Models\ProjectBackup> $recentBackups
 * @property-read int|null $recent_backups_count
 * @property-read Collection<int, \Domain\Projects\Models\ProjectCheckout> $recentCopies
 * @property-read int|null $recent_copies_count
 * @property-read Collection<int, \Domain\Projects\Models\StorageOperation> $recentMoves
 * @property-read int|null $recent_moves_count
 * @property-read Collection<int, \Domain\Projects\Models\ProjectTransfer> $recentTransfers
 * @property-read int|null $recent_transfers_count
 * @property-read \Domain\Projects\Models\StorageOperation|null $runningBackup
 * @property-read Collection<int, \Domain\Projects\Models\StorageOperation> $runningOperations
 * @property-read int|null $running_operations_count
 * @property-read Collection<int, \Domain\Projects\Models\StorageLock> $storageLocks
 * @property-read int|null $storage_locks_count
 * @property-read Collection<int, \Domain\Projects\Models\ProjectStorage> $storages
 * @property-read int|null $storages_count
 * @property-read Collection<int, \Domain\Projects\Models\ProjectTransfer> $transfers
 * @property-read int|null $transfers_count
 * @property-read Collection<int, \Domain\Projects\Models\ProjectStorage> $volumeStorages
 * @property-read int|null $volume_storages_count
 * @property-read Collection<int, \Domain\Projects\Models\ProjectCheckout> $workingCheckouts
 * @property-read int|null $working_checkouts_count
 * @property-read Collection<int, \Domain\Projects\Models\ProjectBackup> $writtenBackups
 * @property-read int|null $written_backups_count
 * @method static \App\Engine\Domains\ModelQuery<static> allowingFolderAgents()
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> havingFoldersAwaitingAccess()
 * @method static \App\Engine\Domains\ModelQuery<static> havingRunningOperations()
 * @method static \App\Engine\Domains\ModelQuery<static> holdingCheckout(string $checkoutId)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingFolder(string $machine, string $folder, string $exceptId)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingLinkOfDigest(string $digest)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> linkedByAgentsKeyDigest(string $digest)
 * @method static \App\Engine\Domains\ModelQuery<static> linkedByKeyDigest(string $digest)
 * @method static \App\Engine\Domains\ModelQuery<static> linkedWithoutReadySource()
 * @method static \App\Engine\Domains\ModelQuery<static> listable()
 * @method static \App\Engine\Domains\ModelQuery<static> lockedByActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> unlinkedWithoutReadySource()
 * @method static \App\Engine\Domains\ModelQuery<static> waitingOnLinkCode(string $code)
 * @method static \App\Engine\Domains\ModelQuery<static> withAssignment(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> withCheckout(string $checkoutId)
 * @method static \App\Engine\Domains\ModelQuery<static> withFolderAgent(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> withFolderAt(string $location)
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withReadySource()
 * @method static \App\Engine\Domains\ModelQuery<static> withStorage(string $storageId)
 * @mixin \Eloquent
 */
#[TakesComments]
#[Table('projects')]
#[Searchable('name')]
#[SequenceNumber('number')]
#[ReloadSignal(ProjectEvent::class, StorageLockEvent::class)]
#[Mentionable(['project'], [
    'number' => ColumnMatch::Number,
    'name' => ColumnMatch::CloseText,
])]
#[Dialog(
    DeleteProjectDialog::class,
    ProjectDockerDialog::class,
    SendFilesDialog::class,
    GetFilesDialog::class,
    CloneRepositoryDialog::class,
)]
final class Project extends RootModel implements ActionableRecord, AddressedRecord, ApiRecordProvider, ListedRecord, ReadableRecord, SearchableRecord
{
    use BelongsToOneActor;
    use MatchesNumber;
    use MatchesWords;
    use ProjectRelationApi;

    /**
     * The relations that say how the project is connected: the folder it is linked to and its newest copy.
     */
    public const array CONNECTION = ['link', 'newestVolumeStorage'];

    /**
     * The lock every project takes, one at a time, to reserve capacity on the installation's disk.
     */
    public const string DISK_CAPACITY_LOCK = 'projects-disk-capacity';

    /**
     * The name of the lock under which a project chooses its letters.
     */
    private const string LETTERS_LOCK = 'project-letters';

    /**
     * The words column.
     */
    protected const string WORDS_COLUMN = 'name';

    /**
     * The values a new project starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['is_docker_allowed' => true];

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'is_docker_allowed' => 'boolean',
            'remote' => ClearableOption::class,
            'branch' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new project with the next project number; refused for a folder where the installation has no host folders.
     */
    public static function create(Actor $actor, HostFolderAvailability $hostFolders, CreateProjectData $data): self
    {
        if ($data->folder->isDefined()) {
            self::assertHostFoldersAvailable($hostFolders);
        }

        $project = new self();

        $project->setActor($actor);

        $project->fillFromData($data);

        $project->short_name = $project->freeLetters();

        $project->save();

        $project->raise(new ProjectCreated($project->id, $project->number));

        if ($data->folder->isEmpty()) {
            $project->issueLinkCode();
        }

        return $project;
    }

    // ----------[ Mutations ]----------

    /**
     * Lets the project's agents use its own Docker, or turns it off, and raises its update event.
     */
    public function changeDocker(ChangeProjectDockerData $data): void
    {
        $this->is_docker_allowed = $data->action->is(DockerAction::Enable);

        $this->save();

        $this->raise(new ProjectDockerAccessChanged($this->id, $this->number));
    }

    /**
     * Changes the project by the given values and raises its update event; refused for a folder where the installation
     * has no host folders.
     */
    public function updateWith(HostFolderAvailability $hostFolders, UpdateProjectData $data): void
    {
        if ($data->givenFolder()->isDefined()) {
            self::assertHostFoldersAvailable($hostFolders);
        }

        $this->fillFromData($data);
        $this->assertLettersFree();

        $this->save();

        foreach ($data->givenFolder() as $folder) {
            $this->moveFolder($folder);
        }

        $this->raise(new ProjectUpdated($this->id, $this->number));
    }

    /**
     * Keeps what an inspection found of each storage it still has.
     */
    public function recordInspections(RecordStorageInspectionData $data): void
    {
        $storages = $this->allStorages()->keyBy('id');

        foreach ($data->inspections as $inspection) {
            $storage = $storages->get($inspection->storageId);

            $storage?->recordInspection($this, $inspection);
        }
    }

    /**
     * Gives the project a link waiting on a new one-time code, or makes the link it has wait on one again.
     */
    public function issueLinkCode(): void
    {
        if (! $this->hasLink()) {
            $this->createLink();

            return;
        }

        $this->getLink()->waitOnNewCode($this);
    }

    /**
     * Links the project to the folder its link script reported, and takes it as the project's folder when it has none; a
     * project made for the link joins the project that already holds that folder instead.
     *
     * @param  LinkProjectFolderData  $data
     * @return void
     */
    public function linkFolder(LinkProjectFolderData $data): void
    {
        $holder = self::query()->holdingFolder($data->machine, $data->folder, $this->id)->option();

        $this->assertHasLink();

        $this->getLink()->updateWith($this, $data);

        if ($holder->isDefined()) {
            $this->joined_project_id = $holder->get()->id;

            $this->save();

            $this->raise(new ProjectFolderLinked($this->id, $this->number));

            return;
        }

        if ($this->hasFolderStorage()) {
            return;
        }

        $storage = $this->createStorage(CreateProjectStorageData::ofFolder($data->folder));

        $this->name = basename($storage->location);
        $this->short_name = $this->freeLetters();

        $this->save();

        $this->raise(new ProjectFolderLinked($this->id, $this->number));
    }

    /**
     * Applies the user's choice to what the project's link reported; a press for a link the page no longer shows changes
     * nothing.
     */
    public function updateLink(UpdateProjectLinkData $data): void
    {
        $this->assertHasLink();

        $isShownLink = $this->getLink()->isShownAs($data);

        if (! $isShownLink) {
            return;
        }

        match ($data->choice) {
            ProjectLinkChoice::KeepFiles => $this->keepLinkedFiles(),
            ProjectLinkChoice::StopAgents => $this->stopFolderAgents(),
            ProjectLinkChoice::Unlink => $this->getLink()->unlinkFolder($this),
        };
    }

    /**
     * Lets agents on the server work in the project's linked folder.
     */
    public function allowFolderAgents(): void
    {
        $this->assertHasLink();

        $this->getLink()->allowAgents($this);
    }

    /**
     * Lets the agent work in the project's linked folder, refused while its user does not allow agents there.
     */
    public function addFolderAgent(Actor $actor): ProjectFolderAgent
    {
        $this->assertFolderAgentsAllowed();

        return $this->createFolderAgent($actor);
    }

    /**
     * Ends the work of agents on the server in the project's linked folder.
     */
    public function stopFolderAgents(): void
    {
        $this->assertHasLink();

        $this->getLink()->stopAgents($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $this->assertNoRunningWork();

        $deleted = (bool) parent::delete();

        $this->raise(new ProjectDeleted($this->id, $this->number));

        return $deleted;
    }

    /**
     * Deletes the project once what only its volumes hold is agreed to be lost; nothing to lose needs no agreement.
     *
     * @param  array<string, StorageContentsData>  $contents
     * @param  DeleteProjectData  $data
     * @return void
     */
    public function deleteAgreed(array $contents, DeleteProjectData $data): void
    {
        $this->assertLossAgreed($contents, $data->agreedDigest);

        $this->delete();
    }

    /**
     * Ends the actor's checkouts that are still active in this project.
     */
    public function endCheckoutsOf(string $actorId): void
    {
        foreach ($this->getActiveCheckoutsOf($actorId) as $checkout) {
            $checkout->end($this);
        }
    }

    /**
     * Takes the folder again after it went missing or changed: the same folder, or the one at its new path, inspected anew;
     * refused where the installation has no host folders.
     */
    public function reconnectStorage(
        ProjectStorage $storage,
        HostFolderAvailability $hostFolders,
        ReconnectProjectStorageData $data,
    ): void {
        self::assertHostFoldersAvailable($hostFolders);

        $storage->reconnect($this, $data);
    }

    /**
     * Forgets a folder that still waits for access; a folder that was given stays.
     */
    public function cancelFolderAccess(ProjectStorage $storage): void
    {
        $storage->assertAwaitsAccess();

        $storage->deleteFor($this);
    }

    /**
     * Counts a try of the work that broke off on an unforeseen error, and gives the work up once it ended as failed.
     */
    public function breakOffOperation(StorageOperation $operation, BreakOffStorageOperationData $data): void
    {
        $operation->breakOff($this, $data);

        $storage = $this->getStorage($operation->storage_id);

        if ($operation->hasFailed() && $operation->isOfSameGeneration($storage)) {
            $this->giveUpWork($operation, $storage);
        }
    }

    /**
     * Keeps how far the work came with what its step gave, and lets its end take effect once. Work about files that were
     * replaced since it started changes nothing but its own row.
     */
    public function updateOperation(StorageOperation $operation, UpdateStorageOperationData $data): void
    {
        if (! $operation->updateWith($this, $data)) {
            return;
        }

        $storage = $this->getStorage($operation->storage_id);

        if (! $operation->isOfSameGeneration($storage)) {
            return;
        }

        $this->keepResultOf($operation, $data->result);

        match ($data->state->status) {
            StorageOperationStatus::Running => null,
            StorageOperationStatus::Done => $this->finishWork($operation, $storage),
            StorageOperationStatus::Failed => $this->giveUpWork($operation, $storage),
        };
    }

    /**
     * Reserves a new volume of its own for one try of an import, with the work that makes it, and gives back the work of
     * filling it; an earlier try's volume, whatever it holds, is left as it is.
     */
    public function reserveImportDestination(
        Installation $installation,
        DiskSpace $space,
        ReserveVolumeData $data,
    ): StorageOperation {
        $preparing = $this->startVolumeWork(
            $installation->newReservation(StoragePurpose::Repository),
            $space,
            $data->neededBytes,
            StorageOperationType::PrepareVolume,
        );

        $storage = $this->getStorage($preparing->storage_id);
        $fill = $this->createOperation($storage, CreateStorageOperationData::of(StorageOperationType::Fill));

        $this->cancelUnusedLink();

        return $fill;
    }

    /**
     * Writes down the backup of the storage that the operation makes or restores.
     */
    public function addBackup(ProjectStorage $storage, StorageOperation $operation): ProjectBackup
    {
        return $this->createBackup($storage, $operation);
    }

    /**
     * Lets the actor write in the storage, giving the lock it has there already; refused while a backup of it is made and
     * while another actor writes in it, in a folder around it or in one inside it.
     */
    public function lockStorage(ProjectStorage $storage, Actor $actor, CreateStorageLockData $data): StorageLock
    {
        $this->assertLockableBy($storage, $actor);

        return $this->firstStorageLocksHeldOn($storage->id, $actor->actorId())
            ->getOrCall(fn (): StorageLock => $this->createStorageLock($storage, $actor, $data));
    }

    /**
     * Gives back every folder of the project the actor writes in.
     *
     * @param  Actor  $actor
     * @return list<StorageLock>
     */
    public function releaseLocksOf(Actor $actor): array
    {
        $locks = $this->getStorageLocksOfActor($actor->actorId())->values()->all();

        foreach ($locks as $lock) {
            $lock->delete();
        }

        return $locks;
    }

    /**
     * Writes a new folder of the project down, not yet inspected. A project that has its files keeps using them until
     * someone chooses the folder; refused where the installation has no host folders.
     */
    public function connectFolder(HostFolderAvailability $hostFolders, ConnectProjectFolderData $data): ProjectStorage
    {
        self::assertHostFoldersAvailable($hostFolders);

        $folder = $data->folder;

        $this->assertFolderNotConnected($folder);

        $hasFiles = $this->hasReadySources();
        $storage = $this->createStorage(CreateProjectStorageData::ofFolder($folder));

        if ($hasFiles) {
            $storage->makePrevious($this);
        }

        return $storage;
    }

    /**
     * The work that deletes the copy or volume with the contents its owner agreed to lose; refused when they are not the
     * contents it holds now. Run again while it goes on, the same work.
     */
    public function startDeletionOf(
        ProjectStorage $storage,
        StorageContentsData $contents,
        DeleteProjectStorageData $data,
    ): StorageOperation {
        $contents->assertAgreed($data->agreedDigest);

        foreach ($this->firstRunningOperationsOn($storage->id) as $running) {
            return $running;
        }

        $storage->startDeletion($this);

        $operation = $this->createOperation($storage, CreateStorageOperationData::of(StorageOperationType::Delete));

        $operation->agreeTo($this, $contents);

        return $operation;
    }

    /**
     * Starts ending the journal's access to a folder, also while other work runs in it; run again, it gives the unlinking
     * already started. The folder and its files stay where they are.
     */
    public function unlinkStorage(ProjectStorage $storage): StorageOperation
    {
        foreach ($this->getRunningUnlinkOf($storage->id) as $started) {
            return $started;
        }

        $storage->unlink($this);

        foreach ($this->findLink() as $link) {
            if ($link->holdsFolderOf($storage)) {
                $link->unlinkFolder($this);
            }
        }

        return $this->createOperation($storage, CreateStorageOperationData::of(StorageOperationType::Unlink));
    }

    /**
     * Adds a transfer of files between the project and the linked folder.
     */
    public function addTransfer(CreateProjectTransferData $data): ProjectTransfer
    {
        return $this->createTransfer($data);
    }

    /**
     * The work that backs up the source, refused while other work goes on in it.
     */
    public function startBackupOf(ProjectStorage $source): StorageOperation
    {
        $this->assertNoWorkOn($source);

        return $this->createOperation($source, CreateStorageOperationData::of(StorageOperationType::Backup));
    }

    /**
     * The actor's new checkout and the work that prepares it, after the one it has in this project ends: on the
     * project's own folder, refused while another actor writes in it, or on a separate copy in a new volume. A subagent's
     * copy is made from the checkout its parent works in, any other from the project's folder.
     *
     * @param  Actor  $actor
     * @param  CreateProjectCheckoutData  $data
     * @param  Installation  $installation
     * @param  DiskSpace  $space
     * @param  int  $neededBytes
     * @param  Option<ProjectCheckout>  $parent
     * @return ProjectCheckout
     */
    public function startCheckoutFor(
        Actor $actor,
        CreateProjectCheckoutData $data,
        Installation $installation,
        DiskSpace $space,
        int $neededBytes,
        Option $parent = new None(),
    ): ProjectCheckout {
        $this->endCheckoutsOf($actor->actorId());

        $source = $parent
            ->map(static fn (ProjectCheckout $checkout): ProjectStorage => $checkout->repositoryStorage())
            ->getOrCall($this->checkoutSource(...));

        $operation = match ($data->mode) {
            FolderMode::ProjectFolder => $this->folderCheckoutFor($actor->actorId(), $source),
            FolderMode::SeparateCopy => $this->startVolumeWork(
                $installation->newReservation(StoragePurpose::SeparateCopy),
                $space,
                $neededBytes,
                StorageOperationType::PrepareCheckout,
            ),
            FolderMode::Worktree => $this->startVolumeWork(
                $installation->newReservation(StoragePurpose::Worktree),
                $space,
                $neededBytes,
                StorageOperationType::PrepareCheckout,
            ),
        };

        return ProjectCheckout::create($this, $actor, $source, $operation, $data);
    }

    /**
     * Prepares the failed checkout again in the storage it has, with new work that keeps the same room.
     */
    public function restartCheckout(ProjectCheckout $checkout): void
    {
        $failed = $this->getOperation($checkout->operation_id);
        $data = CreateStorageOperationData::of($failed->type, $failed->reserved_bytes);

        $checkout->restart($this, $this->createOperation($checkout->storage, $data));
    }

    /**
     * Starts moving the chosen files of the transfer: sent into a copy of the project's current files, which the project
     * uses once they arrived, or packed for the machine to get; the same files chosen again change nothing.
     *
     * @param  ProjectTransfer  $transfer
     * @param  Installation  $installation
     * @param  DiskSpace  $space
     * @param  ApplyProjectTransferData  $data
     * @param  int  $neededBytes
     * @return Option<ProjectTransfer>
     */
    public function startTransfer(
        ProjectTransfer $transfer,
        Installation $installation,
        DiskSpace $space,
        ApplyProjectTransferData $data,
        int $neededBytes,
    ): Option {
        if ($transfer->isApplied()) {
            return None::create();
        }

        $operation = $this->transferWorkFor($transfer, $installation, $space, $neededBytes);

        $transfer->apply($this, $operation, $data);

        return new Some($transfer);
    }

    /**
     * Clones the project's repository on the branch into a volume, for a project whose files are only on the user's
     * machine; the folder there is not touched. The clone that goes on already when it is requested again; refused
     * without a repository, or once the project has files here.
     */
    public function startClone(
        Installation $installation,
        DiskSpace $space,
        ReserveVolumeData $volume,
        CloneProjectRepositoryData $data,
    ): StorageOperation {
        $this->assertWithoutFiles();

        foreach ($this->runningClone() as $running) {
            return $running;
        }

        $this->fillFromData($data);

        $this->remote = $this->cloneAddress()->getOrThrow(ProjectRefused::noRepository());

        $this->save();

        return $this->startRepository($installation, $space, $volume);
    }

    // ----------[ Relations ]----------

    /**
     * The project a project made for a link joined, as that project already held the reported folder.
     *
     * @return BelongsTo<self, $this>
     */
    public function joinedProject(): BelongsTo
    {
        return $this->belongsTo(self::class, 'joined_project_id');
    }

    /**
     * The project's link to a folder on the user's machine, when it has one.
     *
     * @return HasOne<ProjectLink, $this>
     */
    public function link(): HasOne
    {
        return $this->hasOne(ProjectLink::class, 'project_id');
    }

    /**
     * Every folder and volume that holds files of the project, the first made first.
     *
     * @return HasMany<ProjectStorage, $this>
     */
    public function storages(): HasMany
    {
        return $this->hasMany(ProjectStorage::class, 'project_id')->oldest('id');
    }

    /**
     * The Docker stores of all the project's folders.
     *
     * @return HasMany<FolderDocker, $this>
     */
    public function dockerStores(): HasMany
    {
        return $this->hasMany(FolderDocker::class, 'project_id');
    }

    /**
     * The Docker store of one generation of a folder.
     *
     * @param  string  $storageId
     * @param  string  $generation
     * @return HasMany<FolderDocker, $this>
     */
    public function dockerStoreOf(string $storageId, string $generation): HasMany
    {
        return $this->hasMany(FolderDocker::class, 'project_id')->forStorage($storageId)->withGeneration($generation);
    }

    /**
     * The project's own folder.
     *
     * @return HasOne<ProjectStorage, $this>
     */
    public function folderStorage(): HasOne
    {
        return $this->hasOne(ProjectStorage::class, 'project_id')->folder();
    }

    /**
     * Every piece of work on the project's storage.
     *
     * @return HasMany<StorageOperation, $this>
     */
    public function operations(): HasMany
    {
        return $this->hasMany(StorageOperation::class, 'project_id');
    }

    /**
     * The work on the project's storage that still goes on.
     *
     * @return HasMany<StorageOperation, $this>
     */
    public function runningOperations(): HasMany
    {
        return $this->hasMany(StorageOperation::class, 'project_id')->running();
    }

    /**
     * The work that prepares a volume for the project and did not fail.
     *
     * @return HasOne<StorageOperation, $this>
     */
    public function preparingOperation(): HasOne
    {
        return $this->hasOne(StorageOperation::class, 'project_id')->prepareVolume()->notFailed();
    }

    /**
     * The volumes that hold files of the project.
     *
     * @return HasMany<ProjectStorage, $this>
     */
    public function volumeStorages(): HasMany
    {
        return $this->hasMany(ProjectStorage::class, 'project_id')->volume();
    }

    /**
     * The newest volume that holds files of the project.
     *
     * @return HasOne<ProjectStorage, $this>
     */
    public function newestVolumeStorage(): HasOne
    {
        return $this->hasOne(ProjectStorage::class, 'project_id')->volume()
            ->latest('id');
    }

    /**
     * What each actor works in for the project.
     *
     * @return HasMany<ProjectCheckout, $this>
     */
    public function checkouts(): HasMany
    {
        return $this->hasMany(ProjectCheckout::class, 'project_id');
    }

    /**
     * The checkouts that have not ended, the oldest first: who works in the project now.
     *
     * @return HasMany<ProjectCheckout, $this>
     */
    public function workingCheckouts(): HasMany
    {
        return $this->hasMany(ProjectCheckout::class, 'project_id')->notEnded()
            ->oldest();
    }

    /**
     * The checkouts of the actor that have not ended.
     *
     * @param  string  $actorId
     * @return HasMany<ProjectCheckout, $this>
     */
    public function activeCheckoutsOf(string $actorId): HasMany
    {
        return $this->hasMany(ProjectCheckout::class, 'project_id')->forActor($actorId)->notEnded();
    }

    /**
     * Every transfer of files between the project's linked machine and the journal, the oldest first.
     *
     * @return HasMany<ProjectTransfer, $this>
     */
    public function transfers(): HasMany
    {
        return $this->hasMany(ProjectTransfer::class, 'project_id')->oldest();
    }

    /**
     * The transfers of files in the direction, the newest first.
     *
     * @param  TransferDirection  $direction
     * @return HasMany<ProjectTransfer, $this>
     */
    public function transfersToward(TransferDirection $direction): HasMany
    {
        return $this->hasMany(ProjectTransfer::class, 'project_id')->withDirection($direction)->latest();
    }

    /**
     * The transfers whose chosen files the storage work sends.
     *
     * @param  string  $operationId
     * @return HasMany<ProjectTransfer, $this>
     */
    public function transfersOfOperation(string $operationId): HasMany
    {
        return $this->hasMany(ProjectTransfer::class, 'project_id')->forOperation($operationId);
    }

    /**
     * The agents on the server that work in the project's linked folder.
     *
     * @return HasMany<ProjectFolderAgent, $this>
     */
    public function folderAgents(): HasMany
    {
        return $this->hasMany(ProjectFolderAgent::class, 'project_id');
    }

    /**
     * The locks on the project's folders.
     *
     * @return HasMany<StorageLock, $this>
     */
    public function storageLocks(): HasMany
    {
        return $this->hasMany(StorageLock::class, 'project_id');
    }

    /**
     * The locks the actor holds on the project's folders.
     *
     * @param  string  $actorId
     * @return HasMany<StorageLock, $this>
     */
    public function storageLocksOfActor(string $actorId): HasMany
    {
        return $this->hasMany(StorageLock::class, 'project_id')->forActor($actorId);
    }

    /**
     * The locks the actor holds on the storage itself.
     *
     * @param  string  $storageId
     * @param  string  $actorId
     * @return HasMany<StorageLock, $this>
     */
    public function storageLocksHeldOn(string $storageId, string $actorId): HasMany
    {
        return $this->hasMany(StorageLock::class, 'project_id')->onStorage($storageId)->forActor($actorId);
    }

    /**
     * Every backup of the project's files, the oldest first.
     *
     * @return HasMany<ProjectBackup, $this>
     */
    public function backups(): HasMany
    {
        return $this->hasMany(ProjectBackup::class, 'project_id')->oldest();
    }

    /**
     * The backups that were written, the first made first; one that failed is not among them.
     *
     * @return HasMany<ProjectBackup, $this>
     */
    public function writtenBackups(): HasMany
    {
        return $this->hasMany(ProjectBackup::class, 'project_id')->withLocation()->oldest();
    }

    /**
     * The backup the operation writes.
     *
     * @param  string  $operationId
     * @return HasMany<ProjectBackup, $this>
     */
    public function backupsOfOperation(string $operationId): HasMany
    {
        return $this->hasMany(ProjectBackup::class, 'project_id')->forOperation($operationId);
    }

    /**
     * The newest backup that was written.
     *
     * @return HasOne<ProjectBackup, $this>
     */
    public function lastBackup(): HasOne
    {
        return $this->hasOne(ProjectBackup::class, 'project_id')->withLocation()->latest('id');
    }

    /**
     * The backup that is being made now.
     *
     * @return HasOne<StorageOperation, $this>
     */
    public function runningBackup(): HasOne
    {
        return $this->hasOne(StorageOperation::class, 'project_id')->backup()->running();
    }

    /**
     * The newest work on the project's storage, also when it ended.
     *
     * @return HasOne<StorageOperation, $this>
     */
    public function lastOperation(): HasOne
    {
        return $this->hasOne(StorageOperation::class, 'project_id')->latest('id');
    }

    /**
     * The newest moves of files to or from the user's machine that finished, as many as the page shows.
     *
     * @return HasMany<ProjectTransfer, $this>
     */
    public function recentTransfers(): HasMany
    {
        return $this->hasMany(ProjectTransfer::class, 'project_id')->completed()->latest('updated_at')->limit(ProjectPageData::MOMENT_MAXIMUM);
    }

    /**
     * The newest separate copies an agent got, as many as the page shows.
     *
     * @return HasMany<ProjectCheckout, $this>
     */
    public function recentCopies(): HasMany
    {
        return $this->hasMany(ProjectCheckout::class, 'project_id')->separateCopy()->latest()->limit(ProjectPageData::MOMENT_MAXIMUM);
    }

    /**
     * The newest written backups, as many as the page shows.
     *
     * @return HasMany<ProjectBackup, $this>
     */
    public function recentBackups(): HasMany
    {
        return $this->hasMany(ProjectBackup::class, 'project_id')->withLocation()->latest()->limit(ProjectPageData::MOMENT_MAXIMUM);
    }

    /**
     * The newest work that copied or restored the files and finished, as many as the page shows.
     *
     * @return HasMany<StorageOperation, $this>
     */
    public function recentMoves(): HasMany
    {
        return $this->hasMany(StorageOperation::class, 'project_id')->finishedMove()->latest('updated_at')->limit(ProjectPageData::MOMENT_MAXIMUM);
    }

    /**
     * The backups of the storage that came back whole when a restore of them was tested.
     *
     * @param  string  $storageId
     * @return HasMany<ProjectBackup, $this>
     */
    public function testedBackupsOf(string $storageId): HasMany
    {
        return $this->hasMany(ProjectBackup::class, 'project_id')->forStorage($storageId)->restoreTested();
    }

    /**
     * Every folder that holds files of the project, never a volume.
     *
     * @return HasMany<ProjectStorage, $this>
     */
    public function folderStorages(): HasMany
    {
        return $this->hasMany(ProjectStorage::class, 'project_id')->folder();
    }

    /**
     * The checkouts that still work in the storage.
     *
     * @param  string  $storageId
     * @return HasMany<ProjectCheckout, $this>
     */
    public function activeCheckoutsOn(string $storageId): HasMany
    {
        return $this->hasMany(ProjectCheckout::class, 'project_id')->forStorage($storageId)->notEnded();
    }

    /**
     * The worktrees still worked in that share the repository of the storage.
     *
     * @param  string  $storageId
     * @return HasMany<ProjectCheckout, $this>
     */
    public function activeWorktreesOf(string $storageId): HasMany
    {
        return $this->hasMany(ProjectCheckout::class, 'project_id')->worktreesOf($storageId)->notEnded();
    }

    /**
     * The checkouts ever made in the storage, leaving out the shares of them.
     *
     * @param  string  $storageId
     * @return HasMany<ProjectCheckout, $this>
     */
    public function storageCheckoutsOf(string $storageId): HasMany
    {
        return $this->hasMany(ProjectCheckout::class, 'project_id')->forStorage($storageId)->notShared();
    }

    /**
     * The backups the operation restores.
     *
     * @param  string  $operationId
     * @return HasMany<ProjectBackup, $this>
     */
    public function backupsRestoredBy(string $operationId): HasMany
    {
        return $this->hasMany(ProjectBackup::class, 'project_id')->forRestoreOperation($operationId);
    }

    /**
     * The checkouts the operation prepares, leaving out the shares of them that native children hold.
     *
     * @param  string  $operationId
     * @return HasMany<ProjectCheckout, $this>
     */
    public function checkoutsOfOperation(string $operationId): HasMany
    {
        return $this->hasMany(ProjectCheckout::class, 'project_id')->forOperation($operationId)->notShared();
    }

    /**
     * The project's own folder or repository volumes that were checked and found ready, the first made first.
     *
     * @return HasMany<ProjectStorage, $this>
     */
    public function readySources(): HasMany
    {
        return $this->hasMany(ProjectStorage::class, 'project_id')->ready()->repository()
            ->oldest('id');
    }

    /**
     * The work still going on on the storage.
     *
     * @param  string  $storageId
     * @return HasMany<StorageOperation, $this>
     */
    public function runningOperationsOn(string $storageId): HasMany
    {
        return $this->hasMany(StorageOperation::class, 'project_id')->forStorage($storageId)->running();
    }

    /**
     * The work still going on that ends the journal's access to the storage.
     *
     * @param  string  $storageId
     * @return HasMany<StorageOperation, $this>
     */
    public function runningUnlinkOf(string $storageId): HasMany
    {
        return $this->hasMany(StorageOperation::class, 'project_id')->forStorage($storageId)->unlinking()->running();
    }

    /**
     * The work that makes the storage's volume.
     *
     * @param  string  $storageId
     * @return HasMany<StorageOperation, $this>
     */
    public function volumePreparationOf(string $storageId): HasMany
    {
        return $this->hasMany(StorageOperation::class, 'project_id')->forStorage($storageId)->prepareVolume();
    }

    /**
     * The work that fills the storage from outside, also when it ended.
     *
     * @param  string  $storageId
     * @return HasMany<StorageOperation, $this>
     */
    public function fillsOf(string $storageId): HasMany
    {
        return $this->hasMany(StorageOperation::class, 'project_id')->forStorage($storageId)->filling();
    }

    /**
     * The work still going on that fills the storage from outside.
     *
     * @param  string  $storageId
     * @return HasMany<StorageOperation, $this>
     */
    public function runningFillOf(string $storageId): HasMany
    {
        return $this->hasMany(StorageOperation::class, 'project_id')->forStorage($storageId)->filling()->running();
    }

    /**
     * The project's folders that wait for the server to give the agents' Docker access to them.
     *
     * @return HasMany<ProjectStorage, $this>
     */
    public function foldersAwaitingAccess(): HasMany
    {
        return $this->hasMany(ProjectStorage::class, 'project_id')->folder()->waitingForAccess();
    }

    /**
     * The project's folders at that place on the server.
     *
     * @param  string  $location
     * @return HasMany<ProjectStorage, $this>
     */
    public function foldersAt(string $location): HasMany
    {
        return $this->hasMany(ProjectStorage::class, 'project_id')->folder()->withLocation($location);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the project's current files are in a volume; refused when none are ready.
     */
    public function hasFilesInVolume(): bool
    {
        return $this->checkoutSource()->type->is(StorageType::Volume);
    }

    /**
     * Whether the project has a folder, connected on the server or linked on a machine.
     */
    public function hasFolder(): bool
    {
        return $this->folderLocation()->isDefined() || $this->isLinked();
    }

    /**
     * Whether the project's folder is linked.
     */
    public function isLinked(): bool
    {
        return $this->linkStatus()->filter(ProjectLinkStatus::Linked->is(...))->isDefined();
    }

    /**
     * Whether the files are the linked folder on a user's own machine, which this server cannot reach.
     */
    public function isOnlyOnComputer(ProjectStorage $storage): bool
    {
        return $storage->status->is(ProjectStorageStatus::NotChecked) && Option::fromValue($this->link)
            ->filter(static fn (ProjectLink $link): bool => $link->holdsFolderOf($storage))
            ->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * The files that should be on this server and are not ready; none while others are ready to work in.
     *
     * @return Option<ProjectStorage>
     */
    public function awaitedStorage(): Option
    {
        if ($this->readySources->isNotEmpty()) {
            return None::create();
        }

        return Option::fromValue($this->storages->reject($this->isOnlyOnComputer(...))->first());
    }

    /**
     * How the project stands when it waits for no files on this server.
     */
    public function stateWhile(bool $isMachineOnline): ProjectState
    {
        if ($this->readySources->isNotEmpty()) {
            return ProjectState::Ready;
        }

        if (! $isMachineOnline) {
            return ProjectState::ComputerOffline;
        }

        if (! $this->isLinked()) {
            return ProjectState::NoFiles;
        }

        $isWorkedIn = Option::fromValue($this->link)
            ->filter(static fn (ProjectLink $link): bool => $link->allowsAgents() || $link->keeps_files)
            ->isDefined();

        return $isWorkedIn ? ProjectState::Ready : ProjectState::NoServerFiles;
    }

    /**
     * The actors of the agents that work in the linked folder.
     *
     * @return list<string>
     */
    public function folderAgentActorIds(): array
    {
        return array_column($this->allFolderAgents()->all(), 'actor_id');
    }

    /**
     * The key with which the machine of the linked folder fetches the work of agents; none while no agent may work there.
     *
     * @return Option<string>
     */
    public function folderAgentsKey(): Option
    {
        return $this->findLink()->flatMap(static fn (ProjectLink $link): Option => $link->agentsKey());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return SearchHit::of($this, 'projects.show', "#{$this->number} {$this->name}");
    }

    /**
     * Writes down a volume for the project's files and the work that makes it, keeping the room it needs on a disk with that
     * space; the volume it has already when it is requested again.
     */
    public function prepareVolume(
        Installation $installation,
        DiskSpace $space,
        ReserveVolumeData $data,
    ): StorageOperation {
        $preparing = $this->findPreparingOperation();

        if ($preparing->isDefined()) {
            return $preparing->get();
        }

        $operation = $this->startVolumeWork(
            $installation->newReservation(StoragePurpose::Repository),
            $space,
            $data->neededBytes,
            StorageOperationType::PrepareVolume,
        );

        $this->cancelUnusedLink();

        return $operation;
    }

    /**
     * Makes a volume for the project's files with a clone of its remote in it, or an empty Git repository without one;
     * the project's files are there from then on.
     */
    public function startRepository(
        Installation $installation,
        DiskSpace $space,
        ReserveVolumeData $data,
    ): StorageOperation {
        $operation = $this->startVolumeWork(
            $installation->newReservation(StoragePurpose::Repository),
            $space,
            $data->neededBytes,
            StorageOperationType::PrepareRepository,
        );

        $this->cancelUnusedLink();

        return $operation;
    }

    /**
     * The work that restores the backup into a new volume beside the current files, keeping the room it needs on a disk
     * with that space; the same work while it still goes on.
     */
    public function startRestoreOf(
        ProjectBackup $backup,
        Installation $installation,
        DiskSpace $space,
        ReserveVolumeData $data,
    ): StorageOperation {
        $backup->assertRestorable();

        foreach ($backup->restore_operation_id->filter($this->hasRunningOperation(...)) as $runningId) {
            return $this->getRunningOperation($runningId);
        }

        $operation = $this->startVolumeWork(
            $installation->newReservation(StoragePurpose::Restore),
            $space,
            $data->neededBytes,
            StorageOperationType::Restore,
        );

        return $operation;
    }

    /**
     * The work that restores a backup into a new volume that is the project's files from the start, keeping the room it
     * needs on a disk with that space.
     */
    public function startRestoreAsFiles(
        Installation $installation,
        DiskSpace $space,
        ReserveVolumeData $data,
    ): StorageOperation {
        return $this->startVolumeWork(
            $installation->newReservation(StoragePurpose::Repository),
            $space,
            $data->neededBytes,
            StorageOperationType::Restore,
        );
    }

    /**
     * Gives the folder's own Docker store, made the first time it is requested, to the container as its live writer.
     */
    public function grantDocker(ProjectStorage $storage, DockerWriter $writer): FolderDocker
    {
        $store = $this->requestedDockerStoreOf($storage);

        $store->grantTo($writer);

        return $store;
    }

    /**
     * Refuses the folder's own Docker store, made the first time it is requested, while the folder holds a link key.
     */
    public function refuseDocker(ProjectStorage $storage): FolderDocker
    {
        $store = $this->requestedDockerStoreOf($storage);

        $store->refuse();

        return $store;
    }

    /**
     * Every folder generation of the project that kept its own Docker.
     *
     * @return list<DockerStoreFolderData>
     */
    public function dockerFolders(): array
    {
        return $this->dockerStores->map->folder()->values()->all();
    }

    /**
     * The generations of the storage's folder that kept their own Docker.
     *
     * @param  ProjectStorage  $storage
     * @return list<DockerStoreFolderData>
     */
    public function dockerFoldersOf(ProjectStorage $storage): array
    {
        return $this->dockerStores->where('storage_id', $storage->id)->map->folder()->values()->all();
    }

    /**
     * The project's name with what its files at the location are; none when it has no files there.
     *
     * @param  string  $location
     * @return Option<string>
     */
    public function filesLabelAt(string $location): Option
    {
        return Option::fromValue($this->storages->firstWhere('location', $location))->map(
            fn (ProjectStorage $storage): string => __('projects.unknown_volume.label', [
                'project' => $this->name,
                'files' => $storage->label(),
            ]),
        );
    }

    /**
     * When the code of the project's link ends, as a page shows it to the user; 0 for a project without a link.
     */
    public function linkCodeExpiresAt(): int
    {
        return $this->findLink()->map(static fn (ProjectLink $link): int => $link->codeEnd())->getOrElse(0);
    }

    /**
     * The work that copies the project's current files into a new volume, keeping the room it needs on a disk with that
     * space; refused while an agent writes in them.
     *
     * @param  Installation  $installation
     * @param  DiskSpace  $space
     * @param  int  $neededBytes
     * @return StorageOperation
     */
    public function startCopyOfSource(Installation $installation, DiskSpace $space, int $neededBytes): StorageOperation
    {
        self::assertNotHeld($this->checkoutSource());

        return $this->startCopyWork($installation, $space, $neededBytes, StorageOperationType::Copy);
    }

    /**
     * Makes the moved or restored volume the project's current files; the files it used before stay, and agents that
     * worked in them start in the new ones next time. Refused while an agent writes in the current files.
     *
     * @param  ProjectStorage  $storage
     * @return ProjectStorage
     */
    public function switchStorage(ProjectStorage $storage): ProjectStorage
    {
        $storage->assertSwitchable();

        $this->firstReadySource()->forAll(self::assertNotHeld(...));

        $this->useStorage($storage);

        return $storage;
    }

    /**
     * What is left of the project once it is deleted: its name and number, its backups, its volumes with the contents its
     * owner agreed to lose, by the id of their storage, and the folders the server gives it.
     *
     * @param  array<string, StorageContentsData>  $contents
     * @return CreateProjectLeftoverData
     */
    public function leftovers(array $contents): CreateProjectLeftoverData
    {
        $backups = array_values(LeftoverBackupData::collect($this->allWrittenBackups()->all()));
        $volumes = [];

        foreach ($this->allVolumeStorages() as $storage) {
            foreach ($storage->volume as $volume) {
                $volumes[] = LeftoverVolumeData::from([
                    'volume' => $volume,
                    'agreedFingerprint' => $contents[$storage->id]->fingerprint,
                ]);
            }
        }

        return new CreateProjectLeftoverData(
            projectName: $this->name,
            projectNumber: $this->number,
            backups: $backups,
            volumes: $volumes,
            folderGrants: $this->folderStorageIds(),
        );
    }

    /**
     * Where the project's folder stands in an agent's container while the agent works in another project.
     */
    public function folderBeside(): string
    {
        $name = Str::slug($this->name);

        return "/projects/{$name}-{$this->number}";
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function address(): string
    {
        return route('projects.show', $this->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openLabel(): string
    {
        return __('projects.addressed_record.open_label');
    }

    /**
     * Where the project's folder is; none while it waits for one.
     *
     * @return Option<string>
     */
    public function folderLocation(): Option
    {
        return Option::fromValue($this->folderStorage?->location);
    }

    /**
     * The volume the work of filling fills for one try of an import, and where it stands.
     */
    public function importDestination(string $fillId): ImportDestination
    {
        $fill = $this->getOperation($fillId);

        return ImportDestination::of($fill, $this->getStorage($fill->storage_id));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProjectResource
    {
        return ProjectResource::from($this);
    }

    /**
     * The project with its folder, and the line that links a folder of the user's machine while its link waits, or the
     * folder it is linked to.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return ProjectReaderData::from($this);
    }

    /**
     * The project that holds this project's folder: the one it joined when its link reported a folder another project
     * held, else the project itself.
     */
    public function holdingProject(): self
    {
        return Option::fromValue($this->joinedProject)->getOrElse($this);
    }

    /**
     * When the waiting link code stops working, as an ISO 8601 time; none once no code waits.
     *
     * @return Option<string>
     */
    public function linkCodeExpiry(): Option
    {
        return $this->shownLink()->flatMap(static fn (ProjectLink $link): Option => $link->codeExpiry());
    }

    /**
     * The project's actions, the same in its list item's menu and on its reader.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return ProjectActionsData::from($this);
    }

    /**
     * The project as an item of the projects list.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return ProjectListItemData::from($this);
    }

    /**
     * The storage, refused unless it is a separate copy that may be deleted.
     */
    public function deletableStorage(ProjectStorage $storage): ProjectStorage
    {
        $storage->assertDeletable();

        return $storage;
    }

    /**
     * The folder a checkout is made from, refused when the agents reach none.
     */
    public function checkoutSource(): ProjectStorage
    {
        return $this->firstReadySource()->getOrThrow(ProjectRefused::sourceUnreachable());
    }

    /**
     * The line the user runs in a folder to link it, while the project's link waits on its code.
     *
     * @return Option<string>
     */
    public function linkCommand(): Option
    {
        return $this->shownLink()
            ->flatMap(static fn (ProjectLink $link): Option => $link->oneTimeCode())
            ->map(self::linkCommandFor(...));
    }

    /**
     * Where the project's link stands; none while the project has no link, or only a code that ran out or that its ready
     * files make needless.
     *
     * @return Option<ProjectLinkStatus>
     */
    public function linkStatus(): Option
    {
        return $this->shownLink()
            ->filter($this->isLinkUnderWay(...))
            ->map(static fn (ProjectLink $link): ProjectLinkStatus => $link->status);
    }

    /**
     * The address of the project's Git repository: what its linked folder reported, or what it was cloned from; none
     * for a project without one.
     *
     * @return Option<string>
     */
    public function remoteAddress(): Option
    {
        $linkRemote = $this->shownLink()->flatMap(static fn (ProjectLink $link): Option => $link->remote);

        return $linkRemote->orElse($this->remote);
    }

    /**
     * The address the project's repository is cloned from over HTTPS; none for a project without one.
     *
     * @return Option<string>
     */
    public function cloneAddress(): Option
    {
        return $this->remoteAddress()->flatMap(ProjectSource::cloneAddressOf(...));
    }

    /**
     * The work that clones the project's repository now; none while nothing does.
     *
     * @return Option<StorageOperation>
     */
    public function runningClone(): Option
    {
        $clone = $this->runningOperations->first(
            static fn (StorageOperation $work): bool => $work->type->is(StorageOperationType::PrepareRepository),
        );

        return Option::fromValue($clone);
    }

    /**
     * The folder the project is linked to, once it is.
     *
     * @return Option<string>
     */
    public function linkedFolder(): Option
    {
        return $this->shownLink()->flatMap(static fn (ProjectLink $link): Option => $link->folder);
    }

    /**
     * The line the user runs in a folder to link it and open the journal there at once, while the project's link waits on
     * its code.
     *
     * @return Option<string>
     */
    public function linkAndOpenCommand(): Option
    {
        return $this->shownLink()
            ->flatMap(static fn (ProjectLink $link): Option => $link->oneTimeCode())
            ->map(self::linkAndOpenCommandFor(...));
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a project in whose linked folder no agent on the server may work.
     */
    private function assertFolderAgentsAllowed(): void
    {
        $allowing = $this->findLink()->filter(static fn (ProjectLink $link): bool => $link->allowsAgents());

        if ($allowing->isEmpty()) {
            throw ProjectRefused::folderAgentsNotAllowed();
        }
    }

    /**
     * Refuses a project without a link.
     */
    private function assertHasLink(): void
    {
        if (! $this->hasLink()) {
            throw ProjectRefused::linkCodeRefused();
        }
    }

    /**
     * Refuses an agent the folder while a backup of it is made, so nothing writes in it then.
     */
    private function assertNoBackupRunningOn(ProjectStorage $storage): void
    {
        $isBackingUp = $this->getRunningOperationsOn($storage->id)->contains(self::isBackup(...));

        if ($isBackingUp) {
            throw ProjectRefused::backupRunning();
        }
    }

    /**
     * Refuses a lock while a backup of the storage is made or another actor writes near it; never to the actor that has
     * its lock there already.
     */
    private function assertLockableBy(ProjectStorage $storage, Actor $actor): void
    {
        if ($this->hasStorageLocksHeldOn($storage->id, $actor->actorId())) {
            return;
        }

        $this->assertNoBackupRunningOn($storage);

        self::assertNotHeldByOthers($storage, $actor->actorId());
    }

    /**
     * Refuses while any agent writes in the storage, in a folder around it or in one inside it, naming one that does.
     */
    private static function assertNotHeld(ProjectStorage $storage): void
    {
        foreach (StorageLock::queryUnder(self::query())->heldNear($storage)->option() as $lock) {
            throw ProjectRefused::folderLockedBy($lock->holder_name);
        }
    }

    /**
     * Refuses while another actor writes in the storage, in a folder around it or in one inside it, naming one that does.
     */
    private static function assertNotHeldByOthers(ProjectStorage $storage, string $actorId): void
    {
        $locks = StorageLock::queryUnder(self::query())->heldNear($storage)->heldByOthersThan($actorId);

        foreach ($locks->option() as $lock) {
            throw ProjectRefused::folderLockedBy($lock->holder_name);
        }
    }

    /**
     * Refuses a storage while other work goes on in it.
     */
    private function assertNoWorkOn(ProjectStorage $storage): void
    {
        if ($this->hasRunningOperationsOn($storage->id)) {
            throw ProjectRefused::folderBusy();
        }
    }

    /**
     * Refuses a folder of the server where the installation reaches projects only through volumes.
     */
    private static function assertHostFoldersAvailable(HostFolderAvailability $hostFolders): void
    {
        if (! $hostFolders->isAvailable) {
            throw ProjectRefused::hostFoldersUnavailable();
        }
    }

    /**
     * Refuses a folder the project has already, saying so apart for the folder it is linked to on the user's machine.
     */
    private function assertFolderNotConnected(string $folder): void
    {
        $isLinkedFolder = $this->linkedFolder()
            ->filter(static fn (string $linked): bool => $linked === $folder)
            ->isDefined();

        if ($isLinkedFolder) {
            throw ProjectRefused::folderLinked();
        }

        if ($this->hasFoldersAt($folder)) {
            throw ProjectRefused::folderConnected();
        }
    }

    /**
     * Refuses to clone the repository of a project that has files agents work with.
     */
    private function assertWithoutFiles(): void
    {
        if ($this->hasReadySources()) {
            throw ProjectRefused::hasFiles();
        }
    }

    /**
     * Refuses to delete a project whose volumes would be left without an owner; deleting them comes later.
     */
    private function assertNoRunningWork(): void
    {
        if ($this->hasRunningOperations()) {
            throw ProjectRefused::folderBusy();
        }
    }

    /**
     * Refuses to delete the project when its volumes hold work that is nowhere else and its owner did not agree to lose
     * exactly that; an agent never agrees, so only a user can delete such a project.
     *
     * @param  array<string, StorageContentsData>  $contents
     * @param  Option<string>  $agreedDigest
     * @return void
     */
    private function assertLossAgreed(array $contents, Option $agreedDigest = new None()): void
    {
        $losesWork = array_any($contents, static fn (StorageContentsData $volume): bool => $volume->entries !== []);

        if (! $losesWork) {
            return;
        }

        $agreed = $agreedDigest->getOrThrow(ProjectRefused::lossNeedsUser());

        StorageContentsData::combined(array_values($contents))->assertAgreed($agreed);
    }

    /**
     * Refuses new storage while the disk, less the room running work keeps, lacks the bytes it needs.
     */
    private static function assertCapacityFor(DiskSpace $space, int $neededBytes): void
    {
        self::holdDiskCapacity();

        $kept = (int) self::query()->withSum('runningOperations', 'reserved_bytes')
            ->get()
            ->sum('running_operations_sum_reserved_bytes');

        $missing = $neededBytes - ($space->freeBytes - $kept);

        if ($missing > 0) {
            throw ProjectRefused::diskFull($missing);
        }
    }

    /**
     * Refuses letters another project has already.
     */
    private function assertLettersFree(): void
    {
        if ($this->isDirty('short_name') && in_array($this->short_name, $this->takenLetters(), true)) {
            throw ProjectRefused::lettersTaken($this->short_name);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The link as it was loaded with a list or a page, or else as it is stored now.
     *
     * @return Option<ProjectLink>
     */
    private function shownLink(): Option
    {
        if ($this->relationLoaded('link')) {
            return Option::fromValue($this->link);
        }

        return $this->findLink();
    }

    /**
     * Whether a copy of the files is ready, as loaded with a list or a page, or else as it is stored now.
     */
    private function showsReadySources(): bool
    {
        if ($this->relationLoaded('readySources')) {
            return $this->readySources->isNotEmpty();
        }

        return $this->hasReadySources();
    }

    /**
     * The folder's own Docker store, made the first time it is requested.
     */
    private function requestedDockerStoreOf(ProjectStorage $storage): FolderDocker
    {
        return $this->firstDockerStoreOf($storage->id, $storage->generation)
            ->getOrCall(fn (): FolderDocker => $this->createDockerStore($storage));
    }

    /**
     * Keeps the linked folder's files on the machine of the link, where agents work through a driver in a terminal there.
     */
    private function keepLinkedFiles(): void
    {
        $this->assertHasLink();

        $this->getLink()->keepFiles($this);
    }

    /**
     * Keeps what a step of the work gave where it belongs: on the storage, the backup or the checkout.
     */
    private function keepResultOf(StorageOperation $operation, StorageStepResultData $result): void
    {
        foreach ($result->volume as $volume) {
            $this->recordVolumeOf($operation->storage_id, $volume);
        }

        foreach ($result->writtenBackup as $written) {
            $this->firstBackupsOfOperation($operation->id)->get()->markWritten($this, $written);
        }

        foreach ($result->testedRestore as $tested) {
            $this->firstBackupsOfOperation($operation->id)->get()->markTested($this, $tested);
        }

        foreach ($result->preparedCheckout as $prepared) {
            foreach ($this->getCheckoutsOfOperation($operation->id) as $checkout) {
                $checkout->confirm($this, $prepared);
            }
        }
    }

    /**
     * What follows once the work is done: the files are filled, gone or sent.
     */
    private function finishWork(StorageOperation $operation, ProjectStorage $storage): void
    {
        if ($operation->type->is(StorageOperationType::Fill)) {
            $storage->markFilled($this);
        }

        if ($operation->type->is(StorageOperationType::Unlink)) {
            $storage->deleteFor($this);
        }

        if ($operation->type->is(StorageOperationType::Delete)) {
            $storage->finishDeletion($this);
        }

        if ($operation->type->isTransfer()) {
            $this->completeTransferOf($operation, $storage);
        }
    }

    /**
     * What follows once the work failed: files that were to go stay, and the transfer, the checkout or the filling of a
     * volume that waited for it fails.
     */
    private function giveUpWork(StorageOperation $operation, ProjectStorage $storage): void
    {
        if ($operation->type->is(StorageOperationType::Delete)) {
            $storage->cancelDeletion($this);
        }

        if ($operation->type->is(StorageOperationType::PrepareVolume)) {
            $this->failFillsOf($storage, $operation->outcome);
        }

        if ($operation->type->isTransfer()) {
            foreach ($this->getTransfersOfOperation($operation->id) as $transfer) {
                $transfer->fail($this);
            }
        }

        foreach ($this->getCheckoutsOfOperation($operation->id) as $checkout) {
            $checkout->fail($this);
        }
    }

    /**
     * Ends the work that waited to fill the storage from outside, as its volume will never be made, with why when known.
     *
     * @param  ProjectStorage  $storage
     * @param  Option<string>  $reason
     * @return void
     */
    private function failFillsOf(ProjectStorage $storage, Option $reason = new None()): void
    {
        $data = UpdateStorageOperationData::failedWith($reason);

        foreach ($this->getRunningFillOf($storage->id) as $fill) {
            $fill->updateWith($this, $data);
        }
    }

    /**
     * Marks the transfer as arrived and uses the files it sent, unless they went into a separate copy.
     */
    private function completeTransferOf(StorageOperation $operation, ProjectStorage $storage): void
    {
        foreach ($this->getTransfersOfOperation($operation->id) as $transfer) {
            if (! $transfer->is_separate_copy) {
                $this->useStorage($storage);
            }

            $transfer->complete($this);
        }
    }

    /**
     * The letters made from the project's name that no other project has.
     */
    private function freeLetters(): string
    {
        return ProjectLetters::of($this->name, $this->takenLetters());
    }

    /**
     * The letters of all other projects, read while no other project chooses its own.
     *
     * @return list<string>
     */
    private function takenLetters(): array
    {
        TransactionLock::named(self::query()->getConnection(), self::LETTERS_LOCK)->acquire();

        return self::query()->whereKeyNot($this->id)->pluck('short_name')->values()->all();
    }

    /**
     * Waits until no other project reserves disk capacity, and keeps that turn until this command's work is written down.
     */
    private static function holdDiskCapacity(): void
    {
        $database = self::query()->getConnection();

        TransactionLock::named($database, self::DISK_CAPACITY_LOCK)->acquire();
    }

    /**
     * Whether the link says something: it was reported or linked, or its code still runs while the project waits for files.
     */
    private function isLinkUnderWay(ProjectLink $link): bool
    {
        if ($link->status->isNot(ProjectLinkStatus::Waiting)) {
            return true;
        }

        return $link->isWaitingOnCode() && ! $this->showsReadySources();
    }

    /**
     * Whether the operation makes a backup.
     */
    private static function isBackup(StorageOperation $operation): bool
    {
        return $operation->type->is(StorageOperationType::Backup);
    }

    /**
     * Keeps the facts of the storage's volume; one made to be filled from outside waits for its files, also after that
     * work failed.
     */
    private function recordVolumeOf(string $storageId, VolumeInspectionData $volume): void
    {
        $storage = $this->getStorage($storageId);

        if ($this->hasFillsOf($storageId)) {
            $storage->recordVolumeWaitingForFiles($this, $volume);

            return;
        }

        $storage->recordVolume($this, $volume);
    }

    /**
     * The checkout of the source itself, refused while another actor writes in it.
     *
     * @param  string  $actorId
     * @param  ProjectStorage  $source
     * @return StorageOperation
     */
    private function folderCheckoutFor(string $actorId, ProjectStorage $source): StorageOperation
    {
        self::assertNotHeldByOthers($source, $actorId);

        return $this->createOperation($source, CreateStorageOperationData::of(StorageOperationType::PrepareCheckout));
    }

    /**
     * A new volume storage of the project and the work that fills it, keeping the room it needs on a disk with that space.
     */
    private function startVolumeWork(
        VolumeReservation $volume,
        DiskSpace $space,
        int $neededBytes,
        StorageOperationType $type,
    ): StorageOperation {
        self::assertCapacityFor($space, $neededBytes);

        $storage = $this->createStorage(CreateProjectStorageData::ofVolume($volume));

        return $this->createOperation($storage, CreateStorageOperationData::of($type, $neededBytes));
    }

    /**
     * Cancels the link to a folder of the machine nobody used, as the project's files come from a volume now.
     */
    private function cancelUnusedLink(): void
    {
        foreach ($this->findLink()->filter(static fn (ProjectLink $link): bool => $link->isUnused()) as $link) {
            $link->cancelUnused($this);
        }
    }

    /**
     * The storage work that sends a transfer's files into a copy of the current files; none for files a machine gets.
     *
     * @param  ProjectTransfer  $transfer
     * @param  Installation  $installation
     * @param  DiskSpace  $space
     * @param  int  $neededBytes
     * @return Option<StorageOperation>
     */
    private function transferWorkFor(
        ProjectTransfer $transfer,
        Installation $installation,
        DiskSpace $space,
        int $neededBytes,
    ): Option {
        if ($transfer->direction->is(TransferDirection::Get)) {
            return None::create();
        }

        if ($this->firstReadySource()->isEmpty()) {
            $volume = $installation->newReservation(StoragePurpose::Move);
            $work = $this->startVolumeWork($volume, $space, $neededBytes, StorageOperationType::FirstTransfer);

            return new Some($work);
        }

        return new Some($this->startCopyWork($installation, $space, $neededBytes, StorageOperationType::Transfer));
    }

    /**
     * Starts work that copies the project's current files into a new volume.
     */
    private function startCopyWork(
        Installation $installation,
        DiskSpace $space,
        int $neededBytes,
        StorageOperationType $type,
    ): StorageOperation {
        $source = $this->checkoutSource();
        $volume = $installation->newReservation(StoragePurpose::Move);
        $operation = $this->startVolumeWork($volume, $space, $neededBytes, $type);

        $operation->copyFrom($this, $source);

        return $operation;
    }

    /**
     * Makes the storage the project's current files; the files it used before, when there were any, stay, and agents that
     * worked in them start in the new ones next time.
     */
    private function useStorage(ProjectStorage $storage): void
    {
        foreach ($this->firstReadySource() as $current) {
            foreach ($this->getActiveCheckoutsOn($current->id) as $checkout) {
                $checkout->end($this);
            }

            $current->makePrevious($this);
        }

        $storage->makeCurrent($this);
    }

    /**
     * Points the project to another folder; the one it has already changes nothing.
     */
    private function moveFolder(string $folder): void
    {
        $storage = $this->findFolderStorage();

        if ($storage->isEmpty()) {
            $this->createStorage(CreateProjectStorageData::ofFolder($folder));

            return;
        }

        $isMoved = $storage->get()->location !== $folder;

        if ($isMoved) {
            $storage->get()->moveTo($this, MoveProjectStorageData::from(['location' => $folder]));
        }
    }

    /**
     * The line that links a folder with the script of the code.
     */
    private static function linkCommandFor(string $code): string
    {
        return ProjectLink::scriptCommand(route('projects.link-script', $code));
    }

    /**
     * The line that links a folder with the script of the code, which then opens the journal there.
     */
    private static function linkAndOpenCommandFor(string $code): string
    {
        $address = route('projects.link-script', [
            'code' => $code,
            ShowProjectLinkScriptController::OPENS => 1,
        ]);

        return ProjectLink::scriptCommand($address);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the projects whose link reported the folder on the machine, other than the given one and those that joined
     * another.
     *
     * @param  Builder<self>  $query
     * @param  string  $machine
     * @param  string  $folder
     * @param  string  $exceptId
     */
    #[Scope]
    protected function holdingFolder(Builder $query, string $machine, string $folder, string $exceptId): void
    {
        $query->whereKeyNot($exceptId)
            ->whereNull('joined_project_id')
            ->whereHas('link', static function (Builder $link) use ($machine, $folder): void {
                $link->where('machine', $machine)->where('folder', $folder);
            })->oldest();
    }

    /**
     * Keeps the projects an agent can work in: those with a ready copy of their files.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withReadySource(Builder $query): void
    {
        $query->whereHas('readySources');
    }

    /**
     * Keeps the projects of the journal itself whose files are not ready yet, or could not be prepared.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unlinkedWithoutReadySource(Builder $query): void
    {
        $query->whereNull('joined_project_id')
            ->whereDoesntHave('readySources')
            ->whereDoesntHave('link');
    }

    /**
     * Keeps the projects linked to a folder on a user's machine that have no ready copy on the server.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function linkedWithoutReadySource(Builder $query): void
    {
        $query->whereNull('joined_project_id')
            ->whereDoesntHave('readySources')
            ->whereHas('link', static function (Builder $link): void {
                $link->where('status', ProjectLinkStatus::Linked);
            });
    }

    /**
     * Keeps the project whose linked folder holds the key of the digest.
     *
     * @param  Builder<self>  $query
     * @param  string  $digest
     */
    #[Scope]
    protected function linkedByKeyDigest(Builder $query, string $digest): void
    {
        $query->whereHas('link', static function (Builder $link) use ($digest): void {
            $link->where('key_digest', $digest);
        });
    }

    /**
     * Limits the projects to those with an agent of the actor in their linked folder.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function withFolderAgent(Builder $query, string $actorId): void
    {
        $query->whereHas('folderAgents', static fn (Builder $agents): Builder => $agents->where('actor_id', $actorId));
    }

    /**
     * Keeps the projects whose linked folder agents on the server may work in.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function allowingFolderAgents(Builder $query): void
    {
        $query->whereNull('joined_project_id')->whereHas('link', static function (Builder $link): void {
            $link->whereNotNull('agents_key_digest');
        });
    }

    /**
     * Keeps the project in whose linked folder agents work with the key of the digest.
     *
     * @param  Builder<self>  $query
     * @param  string  $digest
     */
    #[Scope]
    protected function linkedByAgentsKeyDigest(Builder $query, string $digest): void
    {
        $query->whereHas('link', static function (Builder $link) use ($digest): void {
            $link->where('agents_key_digest', $digest);
        });
    }

    /**
     * Keeps the project that holds the folder linked with the key of the digest: the linked one itself, or the one it was
     * joined to.
     *
     * @param  Builder<self>  $query
     * @param  string  $digest
     */
    #[Scope]
    protected function holdingLinkOfDigest(Builder $query, string $digest): void
    {
        $linked = self::query()
            ->linkedByKeyDigest($digest)
            ->whereNotNull('joined_project_id')
            ->select('joined_project_id');

        $unjoined = self::query()->linkedByKeyDigest($digest)->whereNull('joined_project_id')->select('id');

        $query->where(static fn (Builder $holding): Builder => $holding->whereIn('id', $linked)->orWhereIn('id', $unjoined));
    }

    /**
     * Keeps the project the storage belongs to.
     *
     * @param  Builder<self>  $query
     * @param  string  $storageId
     */
    #[Scope]
    protected function withStorage(Builder $query, string $storageId): void
    {
        $query->whereHas('storages', static fn (Builder $storages) => $storages->whereKey($storageId));
    }

    /**
     * Keeps the project the checkout belongs to.
     *
     * @param  Builder<self>  $query
     * @param  string  $checkoutId
     */
    #[Scope]
    protected function withCheckout(Builder $query, string $checkoutId): void
    {
        $query->whereHas('checkouts', static fn (Builder $checkouts) => $checkouts->whereKey($checkoutId));
    }

    /**
     * Keeps the project the checkout belongs to.
     *
     * @param  Builder<self>  $query
     * @param  string  $checkoutId
     */
    #[Scope]
    protected function holdingCheckout(Builder $query, string $checkoutId): void
    {
        $query->whereHas('checkouts', static fn ($checkouts) => $checkouts->whereKey($checkoutId));
    }

    /**
     * Keeps the project with a checkout an assignment in the inbox started, and loads that checkout alone.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function withAssignment(Builder $query, string $inboxId): void
    {
        $query->withWhereHas('checkouts', static fn ($checkouts) => $checkouts->forAssignment($inboxId));
    }

    /**
     * Keeps the project whose link waits on the code, while that code has not run out.
     *
     * @param  Builder<self>  $query
     * @param  string  $code
     */
    #[Scope]
    protected function waitingOnLinkCode(Builder $query, string $code): void
    {
        $digest = ProjectLink::digestOf($code);

        $query->whereHas('link', static function (Builder $link) use ($digest): void {
            $link->where('status', ProjectLinkStatus::Waiting)
                ->where('code_digest', $digest)
                ->where('code_expires_at', '>', now());
        });
    }

    /**
     * Keeps the projects whose linked folder lies at the location.
     *
     * @param  Builder<self>  $query
     * @param  string  $location
     */
    #[Scope]
    protected function withFolderAt(Builder $query, string $location): void
    {
        $query->whereHas('folderStorage', static fn (Builder $folder) => $folder->where('location', $location));
    }

    /**
     * Keeps the projects with a folder that waits for access.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function havingFoldersAwaitingAccess(Builder $query): void
    {
        $query->whereHas('foldersAwaitingAccess');
    }

    /**
     * Keeps the projects with storage work that still goes on.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function havingRunningOperations(Builder $query): void
    {
        $query->whereHas('runningOperations');
    }

    /**
     * Loads what each project's item shows beside its name: its folder and where its link stands.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function listable(Builder $query): void
    {
        $query->whereNull('joined_project_id')->with(['link', 'folderStorage', 'readySources']);
    }

    /**
     * Keeps the projects in whose folders the actor writes.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function lockedByActor(Builder $query, string $actorId): void
    {
        $query->whereHas('storageLocks', static fn (Builder $locks): Builder => $locks->forActor($actorId));
    }
}
