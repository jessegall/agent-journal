<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\NumberedRecord;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Domains\RootModel;
use App\Engine\Domains\TransactionLock;
use App\Engine\Projects\Enums\FolderMode;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\AddressedRecord;
use App\Http\Pages\Contracts\CommentTarget;
use App\Http\Pages\Contracts\DockTarget;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Projects\Data\ApplyProjectTransferData;
use Domain\Projects\Data\ChangeProjectDockerData;
use Domain\Projects\Data\ConnectProjectFolderData;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\CreateProjectTransferData;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Data\DeleteProjectStorageData;
use Domain\Projects\Data\DockerStoreFolderData;
use Domain\Projects\Data\LinkProjectFolderData;
use Domain\Projects\Data\MoveProjectStorageData;
use Domain\Projects\Data\NameProjectVolumeData;
use Domain\Projects\Data\ProjectActionsData;
use Domain\Projects\Data\ProjectListItemData;
use Domain\Projects\Data\ProjectReaderData;
use Domain\Projects\Data\ReconnectProjectStorageData;
use Domain\Projects\Data\RecordStorageInspectionData;
use Domain\Projects\Data\ReserveVolumeData;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Dto\CreateProjectLeftover;
use Domain\Projects\Dto\CreateProjectStorage;
use Domain\Projects\Dto\CreateStorageOperation;
use Domain\Projects\Dto\DiskReservation;
use Domain\Projects\Dto\DockerWriter;
use Domain\Projects\Dto\HostFolderAvailability;
use Domain\Projects\Dto\ImportDestination;
use Domain\Projects\Enums\DockerAction;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Enums\ProjectLinkChoice;
use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Events\ProjectCreated;
use Domain\Projects\Events\ProjectDeleted;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Events\ProjectStorageDeleted;
use Domain\Projects\Events\ProjectStorageSwitched;
use Domain\Projects\Events\ProjectStorageUpdated;
use Domain\Projects\Events\ProjectUpdated;
use Domain\Projects\Events\StorageLockEvent;
use Domain\Projects\Events\StorageOperationCreated;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Concerns\Api\ProjectRelationApi;
use Domain\Projects\Resources\ProjectResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * A codebase the journal works in: its name and the folder it lives in on the host. The root of the Projects domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $docker_allowed
 * @property string|null $joined_project_id
 * @property Option<string> $remote
 * @property-read Collection<int, ProjectBackup> $backups
 * @property-read int|null $backups_count
 * @property-read Collection<int, ProjectCheckout> $checkouts
 * @property-read int|null $checkouts_count
 * @property-read Collection<int, FolderDocker> $dockerStores
 * @property-read int|null $docker_stores_count
 * @property-read ProjectStorage|null $folderStorage
 * @property-read Collection<int, ProjectStorage> $folderStorages
 * @property-read int|null $folder_storages_count
 * @property-read Collection<int, ProjectStorage> $foldersAwaitingAccess
 * @property-read int|null $folders_awaiting_access_count
 * @property-read Project|null $joinedProject
 * @property-read ProjectBackup|null $lastBackup
 * @property-read StorageOperation|null $lastOperation
 * @property-read ProjectLink|null $link
 * @property-read ProjectStorage|null $newestVolumeStorage
 * @property-read Collection<int, StorageOperation> $operations
 * @property-read int|null $operations_count
 * @property-read StorageOperation|null $preparingOperation
 * @property-read Collection<int, ProjectStorage> $readySources
 * @property-read int|null $ready_sources_count
 * @property-read StorageOperation|null $runningBackup
 * @property-read Collection<int, StorageOperation> $runningOperations
 * @property-read int|null $running_operations_count
 * @property-read Collection<int, ProjectStorage> $storages
 * @property-read int|null $storages_count
 * @property-read Collection<int, ProjectTransfer> $transfers
 * @property-read int|null $transfers_count
 * @property-read Collection<int, ProjectStorage> $volumeStorages
 * @property-read int|null $volume_storages_count
 * @property-read Collection<int, ProjectCheckout> $workingCheckouts
 * @property-read int|null $working_checkouts_count
 * @property-read Collection<int, ProjectBackup> $writtenBackups
 * @property-read int|null $written_backups_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingFolder(string $machine, string $folder, string $exceptId)
 * @method static \App\Engine\Domains\ModelQuery<static> linkedByKeyDigest(string $digest)
 * @method static \App\Engine\Domains\ModelQuery<static> linkedWithoutReadySource()
 * @method static \App\Engine\Domains\ModelQuery<static> listable()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> waitingOnLinkCode(string $code)
 * @method static \App\Engine\Domains\ModelQuery<static> withActiveCheckoutOf(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> withFolderAt(string $location)
 * @method static \App\Engine\Domains\ModelQuery<static> withFoldersAwaitingAccess()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withReadySource()
 * @method static \App\Engine\Domains\ModelQuery<static> withRunningOperations()
 *
 * @mixin \Eloquent
 */
#[Table('projects')]
final class Project extends RootModel implements ActionableRecord, AddressedRecord, CommentTarget, DockTarget, ListedRecord, NumberedRecord, ReadableRecord
{
    use MatchesNumber;
    use MatchesWords;
    use ProjectRelationApi;

    /**
     * The lock every project takes, one at a time, to reserve capacity on the installation's disk.
     */
    public const string DISK_CAPACITY_LOCK = 'projects-disk-capacity';

    /**
     * The words column.
     */
    protected const string WORDS_COLUMN = 'name';

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'docker_allowed' => 'boolean',
            'remote' => OptionCast::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new project with the next project number; refused for a folder where the installation has no host folders.
     */
    public static function create(Actor $actor, HostFolderAvailability $hostFolders, CreateProjectData $data): self
    {
        if ($data->folder !== '') {
            self::assertHostFoldersAvailable($hostFolders);
        }

        $project = new self();

        $project->fillFromData($data);

        $project->actor_id = $actor->getKey();
        $project->number = NumberAllocator::of(self::class)->next();

        $project->save();

        $project->raise(new ProjectCreated($project->id, $project->number));

        if ($data->folder === '') {
            $project->issueLinkCode();
        }

        if ($data->startsChat) {
            $project->getLink()->startChatOnceLinked($project);
        }

        return $project;
    }

    // ----------[ Mutations ]----------

    /**
     * Adds a transfer of files between the project and the linked folder.
     */
    public function addTransfer(CreateProjectTransferData $data): ProjectTransfer
    {
        return $this->createTransfer($data);
    }

    /**
     * Gives the folder's own Docker store, made the first time it is requested, to the container as its live writer.
     */
    public function grantDocker(ProjectStorage $storage, DockerWriter $writer): FolderDocker
    {
        $store = $this->firstDockerStoreOf($storage->id, $storage->generation)
            ->getOrCall(fn (): FolderDocker => $this->createDockerStore($storage));

        $store->grantTo($writer);

        return $store;
    }

    /**
     * Refuses the folder's own Docker store, made the first time it is requested, while the folder holds a link key.
     */
    public function refuseDocker(ProjectStorage $storage): FolderDocker
    {
        $store = $this->firstDockerStoreOf($storage->id, $storage->generation)
            ->getOrCall(fn (): FolderDocker => $this->createDockerStore($storage));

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
     * Lets the project's agents use its own Docker, or turns it off, and raises its update event.
     */
    public function changeDocker(ChangeProjectDockerData $data): void
    {
        $this->docker_allowed = $data->action->is(DockerAction::Enable);

        $this->save();

        $this->raise(new ProjectUpdated($this->id, $this->number));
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

            if ($storage !== null) {
                $storage->recordInspection($this, $inspection);
            }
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
     * @param  Option<self>  $holder  the project whose link already reported the same folder on the same machine
     * @return void
     */
    public function linkFolder(LinkProjectFolderData $data, Option $holder): void
    {
        $this->assertHasLink();

        $this->getLink()->updateWith($this, $data);

        if ($holder->isDefined()) {
            $this->joined_project_id = $holder->get()->id;

            $this->save();

            $this->raise(new ProjectUpdated($this->id, $this->number));

            return;
        }

        if ($this->hasFolderStorage()) {
            return;
        }

        $storage = $this->createStorage(CreateProjectStorage::of(StorageType::Folder, $data->folder));

        $this->name = basename($storage->location);

        $this->save();

        $this->raise(new ProjectUpdated($this->id, $this->number));
    }

    /**
     * When the code of the project's link ends, as a page shows it to the user; 0 for a project without a link.
     */
    public function linkCodeExpiresAt(): int
    {
        return $this->findLink()->map(ProjectLink::codeEndOf(...))->getOrElse(0);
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
        };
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
     * Writes down a volume for the project's files and the work that makes it, keeping the room it needs on a disk with that
     * space; the volume it has already when it is requested again.
     */
    public function prepareVolume(string $installationId, DiskSpace $space, ReserveVolumeData $data): StorageOperation
    {
        $preparing = $this->findPreparingOperation();

        if ($preparing->isDefined()) {
            return $preparing->get();
        }

        $operation = $this->startVolumeWork(
            $installationId,
            $space,
            $data->neededBytes,
            StorageOperationType::PrepareVolume,
            VolumePurpose::Repository,
        );

        $this->cancelUnusedLink();

        $this->raise(new StorageOperationCreated($this->id, $this->number));

        return $operation;
    }

    /**
     * Makes a volume for the project's files with an empty Git repository in it; the project's files are there from then
     * on.
     */
    public function startRepository(string $installationId, DiskSpace $space, ReserveVolumeData $data): StorageOperation
    {
        $operation = $this->startVolumeWork(
            $installationId,
            $space,
            $data->neededBytes,
            StorageOperationType::PrepareRepository,
            VolumePurpose::Repository,
        );

        $this->cancelUnusedLink();

        $this->raise(new StorageOperationCreated($this->id, $this->number));

        return $operation;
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
     * Reserves a new volume of its own for one try of an import, with the work that makes it, and gives back the work of
     * filling it; an earlier try's volume, whatever it holds, is left as it is.
     */
    public function reserveImportDestination(
        string $installationId,
        DiskSpace $space,
        ReserveVolumeData $data,
    ): StorageOperation {
        $preparing = $this->startVolumeWork(
            $installationId,
            $space,
            $data->neededBytes,
            StorageOperationType::PrepareVolume,
            VolumePurpose::Repository,
        );

        $storage = $this->getStorage($preparing->storage_id);
        $fill = $this->createOperation($storage, CreateStorageOperation::of(StorageOperationType::Fill));

        $this->cancelUnusedLink();

        $this->raise(new StorageOperationCreated($this->id, $this->number));

        return $fill;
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
        $storage = $this->createStorage(CreateProjectStorage::of(StorageType::Folder, $folder));

        if ($hasFiles) {
            $storage->makePrevious($this);
        }

        $this->raise(new ProjectStorageUpdated($this->id, $this->number));

        return $storage;
    }

    /**
     * The actor's new checkout and the work that prepares it, after its checkouts in the projects it works in end: on the
     * project's own folder, refused while another actor writes in it, or on a separate copy in a new volume.
     *
     * @param  Actor  $actor
     * @param  CreateProjectCheckoutData  $data
     * @param  list<Project>  $workingProjects  the projects where the actor has a checkout now
     * @param  array<int, StorageLock>  $heldLocks  the locks on the source, a folder around it or one inside it
     * @param  string  $installationId
     * @param  DiskSpace  $space
     * @param  int  $neededBytes
     * @return ProjectCheckout
     */
    public function startCheckoutFor(
        Actor $actor,
        CreateProjectCheckoutData $data,
        array $workingProjects,
        array $heldLocks,
        string $installationId,
        DiskSpace $space,
        int $neededBytes,
    ): ProjectCheckout {
        foreach ($workingProjects as $working) {
            $working->endCheckoutsOf($actor->getKey());
        }

        $source = $this->checkoutSource();

        $operation = match ($data->mode) {
            FolderMode::ProjectFolder => $this->folderCheckoutFor($actor->getKey(), $source, $heldLocks),
            FolderMode::SeparateCopy => $this->volumeCheckoutFor(
                $installationId,
                $space,
                $neededBytes,
                VolumePurpose::SeparateCopy,
            ),
            FolderMode::Worktree => $this->volumeCheckoutFor(
                $installationId,
                $space,
                $neededBytes,
                VolumePurpose::Worktree,
            ),
        };

        return ProjectCheckout::create($this, $actor, $source, $operation, $data);
    }

    /**
     * The work that backs up the source, refused while other work goes on in it.
     */
    public function startBackupOf(ProjectStorage $source): StorageOperation
    {
        $this->assertNoWorkOn($source);

        return $this->createOperation($source, CreateStorageOperation::of(StorageOperationType::Backup));
    }

    /**
     * The work that restores the backup into a new volume beside the current files, keeping the room it needs on a disk
     * with that space; the same work while it still goes on.
     */
    public function startRestoreOf(
        ProjectBackup $backup,
        string $installationId,
        DiskSpace $space,
        ReserveVolumeData $data,
    ): StorageOperation {
        $backup->assertRestorable();

        foreach ($backup->restore_operation_id->filter($this->hasRunningOperation(...)) as $runningId) {
            return $this->getRunningOperation($runningId);
        }

        $operation = $this->startVolumeWork(
            $installationId,
            $space,
            $data->neededBytes,
            StorageOperationType::Restore,
            VolumePurpose::Restore,
        );

        $this->raise(new StorageOperationCreated($this->id, $this->number));

        return $operation;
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

        $operation = $this->createOperation($storage, CreateStorageOperation::of(StorageOperationType::Delete));

        $operation->agreeTo($this, $contents);

        $this->raise(new StorageOperationCreated($this->id, $this->number));

        return $operation;
    }

    /**
     * The work that restores a backup into a new volume that is the project's files from the start, keeping the room it
     * needs on a disk with that space.
     */
    public function startRestoreAsFiles(
        string $installationId,
        DiskSpace $space,
        ReserveVolumeData $data,
    ): StorageOperation {
        $operation = $this->startVolumeWork(
            $installationId,
            $space,
            $data->neededBytes,
            StorageOperationType::Restore,
            VolumePurpose::Repository,
        );

        $this->raise(new StorageOperationCreated($this->id, $this->number));

        return $operation;
    }

    /**
     * The work that copies the project's current files into a new volume, keeping the room it needs on a disk with that
     * space; refused while an agent writes in them.
     *
     * @param  array<int, StorageLock>  $heldLocks  the locks on the current files, a folder around them or one inside them
     * @param  string  $installationId
     * @param  DiskSpace  $space
     * @param  int  $neededBytes
     * @return StorageOperation
     */
    public function startCopyOfSource(
        array $heldLocks,
        string $installationId,
        DiskSpace $space,
        int $neededBytes,
    ): StorageOperation {
        StorageLock::assertNoneHeld($heldLocks);

        return $this->startCopyWork($installationId, $space, $neededBytes, StorageOperationType::Copy);
    }

    /**
     * Starts moving the chosen files of the transfer: sent into a copy of the project's current files, which the project
     * uses once they arrived, or packed for the machine to get; the same files chosen again change nothing.
     *
     * @param  ProjectTransfer  $transfer
     * @param  string  $installationId
     * @param  DiskSpace  $space
     * @param  int  $neededBytes
     * @param  ApplyProjectTransferData  $data
     * @return Option<ProjectTransfer>
     */
    public function startTransfer(
        ProjectTransfer $transfer,
        string $installationId,
        DiskSpace $space,
        int $neededBytes,
        ApplyProjectTransferData $data,
    ): Option {
        if ($transfer->isApplied()) {
            return None::create();
        }

        $operation = $this->transferWorkFor($transfer, $installationId, $space, $neededBytes);

        $transfer->apply($this, $operation, $data);

        return new Some($transfer);
    }

    /**
     * Makes the moved or restored volume the project's current files; the files it used before stay, and agents that
     * worked in them start in the new ones next time. Refused while an agent writes in the current files.
     *
     * @param  ProjectStorage  $storage
     * @param  array<int, StorageLock>  $heldLocks  the locks on the current files, a folder around them or one inside them
     * @return ProjectStorage
     */
    public function switchStorage(ProjectStorage $storage, array $heldLocks): ProjectStorage
    {
        $storage->assertSwitchable();

        StorageLock::assertNoneHeld($heldLocks);

        $this->useStorage($storage);

        return $storage;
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
     * Starts ending the journal's access to a folder; run again, it gives the work already running. The folder and its
     * files stay where they are.
     */
    public function unlinkStorage(ProjectStorage $storage): StorageOperation
    {
        $running = $this->runningOperationOn($storage->id);

        if ($running !== null) {
            return $running;
        }

        $storage->unlink($this);

        foreach ($this->findLink() as $link) {
            if ($link->holdsFolderOf($storage)) {
                $link->unlinkFolder($this);
            }
        }

        $operation = $this->createOperation($storage, CreateStorageOperation::of(StorageOperationType::Unlink));

        $this->raise(new StorageOperationCreated($this->id, $this->number));

        return $operation;
    }

    /**
     * The running work on the storage; none while nothing runs on it.
     */
    private function runningOperationOn(string $storageId): StorageOperation|null
    {
        foreach ($this->allOperations() as $operation) {
            $isRunningOnStorage = $operation->storage_id === $storageId && $operation->isRunning();

            if ($isRunningOnStorage) {
                return $operation;
            }
        }

        return null;
    }

    /**
     * Keeps the linked folder's files on the machine of the link, where agents work through a program in a terminal there.
     */
    private function keepLinkedFiles(): void
    {
        $this->assertHasLink();

        $this->getLink()->keepFiles($this);
    }

    /**
     * Forgets a folder that still waits for access; a folder that was given stays.
     */
    public function cancelFolderAccess(ProjectStorage $storage): void
    {
        $storage->assertAwaitsAccess();

        $storage->delete();

        $this->raise(new ProjectStorageUpdated($this->id, $this->number));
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

        if ($operation->type->removesStorage()) {
            $storage->delete();

            $this->raise(new ProjectStorageUpdated($this->id, $this->number));
        }

        if ($operation->type->is(StorageOperationType::Delete)) {
            $this->raise(new ProjectStorageDeleted($this->id, $this->number));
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
     * Ends the work that waited to fill the storage from outside, as its volume will never be made.
     */
    private function failFillsOf(ProjectStorage $storage, string $reason): void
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
     * What is left of the project once it is deleted: its name and number, its backups, its volumes with the contents its
     * owner agreed to lose, by the id of their storage, and the folders the server gives it.
     *
     * @param  array<string, StorageContentsData>  $contents
     * @return CreateProjectLeftover
     */
    public function leftovers(array $contents): CreateProjectLeftover
    {
        $backups = $this->allWrittenBackups()->values()->all();
        $volumes = [];

        foreach ($this->allVolumeStorages() as $storage) {
            foreach ($storage->volume as $volume) {
                $volumes[] = [
                    'volume' => $volume,
                    'agreedFingerprint' => $contents[$storage->id]->fingerprint,
                ];
            }
        }

        $folderGrants = $this->folderStorageIds();

        return CreateProjectLeftover::from([
            'projectName' => $this->name,
            'projectNumber' => $this->number,
            'backups' => $backups,
            'volumes' => $volumes,
            'folderGrants' => $folderGrants,
        ]);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the project's files are a volume the journal keeps, with no repository elsewhere and no folder on a
     * user's machine, so it can be published to a new repository.
     */
    public function isPublishable(): bool
    {
        $hasVolume = $this->repositoryVolume()->isDefined();

        return $hasVolume && $this->remoteAddress()->isEmpty() && $this->linkedFolder()->isEmpty();
    }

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

    // ----------[ Getters ]----------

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
     * The line the user runs in a folder to link it; none once no code waits.
     *
     * @return Option<string>
     */
    public function linkCommandLine(): Option
    {
        return $this->linkCommand();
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
        return $this->findLink()->flatMap(static fn (ProjectLink $link): Option => $link->codeExpiry());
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

    // ----------[ Asserts ]----------

    /**
     * Refuses a folder for a project that never made a link line.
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
    public function assertNoBackupRunningOn(ProjectStorage $storage): void
    {
        $isBackingUp = $this->getRunningOperationsOn($storage->id)->contains(self::isBackup(...));

        if ($isBackingUp) {
            throw ProjectRefused::backupRunning();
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
     * @param  string  $agreedDigest
     */
    private function assertLossAgreed(array $contents, string $agreedDigest): void
    {
        $losesWork = array_any($contents, static fn (StorageContentsData $volume): bool => $volume->entries !== []);

        if (! $losesWork) {
            return;
        }

        if ($agreedDigest === '') {
            throw ProjectRefused::lossNeedsUser();
        }

        StorageContentsData::combined(array_values($contents))->assertAgreed($agreedDigest);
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

        $missing = DiskReservation::of($space, $kept)->missingFor($neededBytes);

        if ($missing > 0) {
            throw ProjectRefused::diskFull($missing);
        }
    }

    // ----------[ Internals ]----------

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

        return $link->isWaitingOnCode() && ! $this->hasReadySources();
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
     * @param  array<int, StorageLock>  $heldLocks
     * @return StorageOperation
     */
    private function folderCheckoutFor(string $actorId, ProjectStorage $source, array $heldLocks): StorageOperation
    {
        StorageLock::assertNotHeldByOthers($heldLocks, $actorId);

        return $this->createOperation($source, CreateStorageOperation::of(StorageOperationType::PrepareCheckout));
    }

    /**
     * The checkout of a separate copy or a worktree of the source, in a new volume of that purpose.
     */
    private function volumeCheckoutFor(
        string $installationId,
        DiskSpace $space,
        int $neededBytes,
        VolumePurpose $purpose,
    ): StorageOperation {
        return $this->startVolumeWork(
            $installationId,
            $space,
            $neededBytes,
            StorageOperationType::PrepareCheckout,
            $purpose,
        );
    }

    /**
     * A new volume storage of the project and the work that fills it, keeping the room it needs on a disk with that space.
     */
    private function startVolumeWork(
        string $installationId,
        DiskSpace $space,
        int $neededBytes,
        StorageOperationType $type,
        VolumePurpose $purpose,
    ): StorageOperation {
        self::assertCapacityFor($space, $neededBytes);

        $storage = $this->createStorage(CreateProjectStorage::of(StorageType::Volume, ''));

        $storage->nameVolume($this, $installationId, NameProjectVolumeData::from(['purpose' => $purpose]));

        return $this->createOperation($storage, CreateStorageOperation::of($type, $neededBytes));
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
     * @param  string  $installationId
     * @param  DiskSpace  $space
     * @param  int  $neededBytes
     * @return Option<StorageOperation>
     */
    private function transferWorkFor(
        ProjectTransfer $transfer,
        string $installationId,
        DiskSpace $space,
        int $neededBytes,
    ): Option {
        if ($transfer->direction->is(TransferDirection::Get)) {
            return None::create();
        }

        if ($this->firstReadySource()->isEmpty()) {
            $type = StorageOperationType::FirstTransfer;

            return new Some($this->startVolumeWork($installationId, $space, $neededBytes, $type, VolumePurpose::Move));
        }

        return new Some($this->startCopyWork($installationId, $space, $neededBytes, StorageOperationType::Transfer));
    }

    /**
     * Starts work that copies the project's current files into a new volume.
     */
    private function startCopyWork(
        string $installationId,
        DiskSpace $space,
        int $neededBytes,
        StorageOperationType $type,
    ): StorageOperation {
        $source = $this->checkoutSource();
        $operation = $this->startVolumeWork($installationId, $space, $neededBytes, $type, VolumePurpose::Move);

        $operation->copyFrom($this, $source);

        $this->raise(new StorageOperationCreated($this->id, $this->number));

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

        $this->raise(new ProjectStorageSwitched($this->id, $this->number));
    }

    /**
     * Points the project to another folder; the one it has already changes nothing.
     */
    private function moveFolder(string $folder): void
    {
        $storage = $this->findFolderStorage();

        if ($storage->isEmpty()) {
            $this->createStorage(CreateProjectStorage::of(StorageType::Folder, $folder));

            return;
        }

        $isMoved = $storage->get()->location !== $folder;

        if ($isMoved) {
            $storage->get()->moveTo($this, MoveProjectStorageData::from(['location' => $folder]));
        }
    }

    /**
     * The line the user runs in a folder to link it, while the project's link waits on its code.
     *
     * @return Option<string>
     */
    public function linkCommand(): Option
    {
        return $this->findLink()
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
        return $this->findLink()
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
        $linkRemote = $this->findLink()->flatMap(static fn (ProjectLink $link): Option => $link->remote);

        return $linkRemote->orElse($this->remote);
    }

    /**
     * The name of the ready volume that holds the project's files; none while they are elsewhere.
     *
     * @return Option<string>
     */
    public function repositoryVolume(): Option
    {
        return $this->firstReadySource()->filter(self::isVolume(...))->map(self::locationOf(...));
    }

    /**
     * The folder the project is linked to, once it is.
     *
     * @return Option<string>
     */
    public function linkedFolder(): Option
    {
        return $this->findLink()->flatMap(static fn (ProjectLink $link): Option => $link->folder);
    }

    /**
     * The line the user runs in a folder to link it and start a chat there, while the project's link was made for that and
     * waits on its code.
     *
     * @return Option<string>
     */
    public function linkAndStartCommand(): Option
    {
        return $this->findLink()
            ->filter(static fn (ProjectLink $link): bool => $link->starts_chat)
            ->flatMap(static fn (ProjectLink $link): Option => $link->oneTimeCode())
            ->map(self::linkCommandFor(...));
    }

    /**
     * The line the user runs in a folder to link it to the project, with the link's code.
     */
    private static function linkCommandFor(string $code): string
    {
        return 'curl -fsSL "'.route('projects.link-script', $code).'" | sh';
    }

    /**
     * Whether the storage is a volume of the journal.
     */
    private static function isVolume(ProjectStorage $storage): bool
    {
        return $storage->type->is(StorageType::Volume);
    }

    /**
     * Where the storage keeps the files: a volume's name or a folder's path.
     */
    private static function locationOf(ProjectStorage $storage): string
    {
        return $storage->location;
    }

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
        return $this->hasMany(ProjectStorage::class, 'project_id')->orderBy('id');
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
        return $this->hasMany(FolderDocker::class, 'project_id')
            ->where('storage_id', $storageId)
            ->where('generation', $generation);
    }

    /**
     * The project's own folder.
     *
     * @return HasOne<ProjectStorage, $this>
     */
    public function folderStorage(): HasOne
    {
        return $this->hasOne(ProjectStorage::class, 'project_id')->where('type', StorageType::Folder);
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
        return $this->hasMany(StorageOperation::class, 'project_id')->where('status', StorageOperationStatus::Running);
    }

    /**
     * The work that prepares a volume for the project and did not fail.
     *
     * @return HasOne<StorageOperation, $this>
     */
    public function preparingOperation(): HasOne
    {
        return $this->hasOne(StorageOperation::class, 'project_id')
            ->where('type', StorageOperationType::PrepareVolume)
            ->where('status', '!=', StorageOperationStatus::Failed);
    }

    /**
     * The volumes that hold files of the project.
     *
     * @return HasMany<ProjectStorage, $this>
     */
    public function volumeStorages(): HasMany
    {
        return $this->hasMany(ProjectStorage::class, 'project_id')->where('type', StorageType::Volume);
    }

    /**
     * The newest volume that holds files of the project.
     *
     * @return HasOne<ProjectStorage, $this>
     */
    public function newestVolumeStorage(): HasOne
    {
        return $this->hasOne(ProjectStorage::class, 'project_id')
            ->where('type', StorageType::Volume)
            ->orderByDesc('id');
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
        return $this->hasMany(ProjectCheckout::class, 'project_id')
            ->where('status', '<>', ProjectCheckoutStatus::Ended)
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
        return $this->hasMany(ProjectCheckout::class, 'project_id')
            ->where('actor_id', $actorId)
            ->where('status', '<>', ProjectCheckoutStatus::Ended);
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
        return $this->hasMany(ProjectTransfer::class, 'project_id')->where('direction', $direction)->latest();
    }

    /**
     * The transfers whose chosen files the storage work sends.
     *
     * @param  string  $operationId
     * @return HasMany<ProjectTransfer, $this>
     */
    public function transfersOfOperation(string $operationId): HasMany
    {
        return $this->hasMany(ProjectTransfer::class, 'project_id')->where('operation_id', $operationId);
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
        return $this->hasMany(ProjectBackup::class, 'project_id')->whereNotNull('location')->oldest();
    }

    /**
     * The backup the operation writes.
     *
     * @param  string  $operationId
     * @return HasMany<ProjectBackup, $this>
     */
    public function backupsOfOperation(string $operationId): HasMany
    {
        return $this->hasMany(ProjectBackup::class, 'project_id')->where('operation_id', $operationId);
    }

    /**
     * The newest backup that was written.
     *
     * @return HasOne<ProjectBackup, $this>
     */
    public function lastBackup(): HasOne
    {
        return $this->hasOne(ProjectBackup::class, 'project_id')->whereNotNull('location')->orderByDesc('id');
    }

    /**
     * The backup that is being made now.
     *
     * @return HasOne<StorageOperation, $this>
     */
    public function runningBackup(): HasOne
    {
        return $this->hasOne(StorageOperation::class, 'project_id')
            ->where('type', StorageOperationType::Backup)
            ->where('status', StorageOperationStatus::Running);
    }

    /**
     * The newest work on the project's storage, also when it ended.
     *
     * @return HasOne<StorageOperation, $this>
     */
    public function lastOperation(): HasOne
    {
        return $this->hasOne(StorageOperation::class, 'project_id')->orderByDesc('id');
    }

    /**
     * The backups of the storage that came back whole when a restore of them was tested.
     *
     * @param  string  $storageId
     * @return HasMany<ProjectBackup, $this>
     */
    public function testedBackupsOf(string $storageId): HasMany
    {
        return $this->hasMany(ProjectBackup::class, 'project_id')
            ->where('storage_id', $storageId)
            ->where('is_restore_tested', true);
    }

    /**
     * Every folder that holds files of the project, never a volume.
     *
     * @return HasMany<ProjectStorage, $this>
     */
    public function folderStorages(): HasMany
    {
        return $this->hasMany(ProjectStorage::class, 'project_id')->where('type', StorageType::Folder);
    }

    /**
     * The checkouts that still work in the storage.
     *
     * @param  string  $storageId
     * @return HasMany<ProjectCheckout, $this>
     */
    public function activeCheckoutsOn(string $storageId): HasMany
    {
        return $this->hasMany(ProjectCheckout::class, 'project_id')
            ->where('storage_id', $storageId)
            ->where('status', '!=', ProjectCheckoutStatus::Ended);
    }

    /**
     * The backups the operation restores.
     *
     * @param  string  $operationId
     * @return HasMany<ProjectBackup, $this>
     */
    public function backupsRestoredBy(string $operationId): HasMany
    {
        return $this->hasMany(ProjectBackup::class, 'project_id')->where('restore_operation_id', $operationId);
    }

    /**
     * The checkouts the operation prepares, leaving out the shares of them that native children hold.
     *
     * @param  string  $operationId
     * @return HasMany<ProjectCheckout, $this>
     */
    public function checkoutsOfOperation(string $operationId): HasMany
    {
        return $this->hasMany(ProjectCheckout::class, 'project_id')->where('operation_id', $operationId)->notShared();
    }

    /**
     * The project's own folder or repository volumes that were checked and found ready, the first made first.
     *
     * @return HasMany<ProjectStorage, $this>
     */
    public function readySources(): HasMany
    {
        return $this->hasMany(ProjectStorage::class, 'project_id')
            ->where('status', ProjectStorageStatus::Ready)
            ->where('purpose', VolumePurpose::Repository)
            ->orderBy('id');
    }

    /**
     * The work still going on on the storage.
     *
     * @param  string  $storageId
     * @return HasMany<StorageOperation, $this>
     */
    public function runningOperationsOn(string $storageId): HasMany
    {
        return $this->hasMany(StorageOperation::class, 'project_id')
            ->where('storage_id', $storageId)
            ->where('status', StorageOperationStatus::Running);
    }

    /**
     * The work that makes the storage's volume.
     *
     * @param  string  $storageId
     * @return HasMany<StorageOperation, $this>
     */
    public function volumePreparationOf(string $storageId): HasMany
    {
        return $this->hasMany(StorageOperation::class, 'project_id')
            ->where('storage_id', $storageId)
            ->where('type', StorageOperationType::PrepareVolume);
    }

    /**
     * The work that fills the storage from outside, also when it ended.
     *
     * @param  string  $storageId
     * @return HasMany<StorageOperation, $this>
     */
    public function fillsOf(string $storageId): HasMany
    {
        return $this->hasMany(StorageOperation::class, 'project_id')
            ->where('storage_id', $storageId)
            ->where('type', StorageOperationType::Fill);
    }

    /**
     * The work still going on that fills the storage from outside.
     *
     * @param  string  $storageId
     * @return HasMany<StorageOperation, $this>
     */
    public function runningFillOf(string $storageId): HasMany
    {
        return $this->hasMany(StorageOperation::class, 'project_id')
            ->where('storage_id', $storageId)
            ->where('type', StorageOperationType::Fill)
            ->where('status', StorageOperationStatus::Running);
    }

    /**
     * The project's folders that wait for the server to give the agents' Docker access to them.
     *
     * @return HasMany<ProjectStorage, $this>
     */
    public function foldersAwaitingAccess(): HasMany
    {
        return $this->hasMany(ProjectStorage::class, 'project_id')
            ->where('type', StorageType::Folder)
            ->where('status', ProjectStorageStatus::WaitingForAccess);
    }

    /**
     * The project's folders at that place on the server.
     *
     * @param  string  $location
     * @return HasMany<ProjectStorage, $this>
     */
    public function foldersAt(string $location): HasMany
    {
        return $this->hasMany(ProjectStorage::class, 'project_id')
            ->where('type', StorageType::Folder)
            ->where('location', $location);
    }

    // ----------[ Queries ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            ProjectEvent::class,
            StorageLockEvent::class,
        ];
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
     * Limits the projects to those the actor works in now.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function withActiveCheckoutOf(Builder $query, string $actorId): void
    {
        $query->whereHas('checkouts', static fn (Builder $checkouts) => $checkouts->activeOf($actorId));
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
    protected function withFoldersAwaitingAccess(Builder $query): void
    {
        $query->whereHas('foldersAwaitingAccess');
    }

    /**
     * Keeps the projects with storage work that still goes on.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withRunningOperations(Builder $query): void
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
        $query->whereNull('joined_project_id')->with(['link', 'folderStorage']);
    }
}
