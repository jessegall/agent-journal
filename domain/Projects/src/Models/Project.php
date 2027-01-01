<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\AddressedRecord;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\RootModel;
use App\Engine\Installers\Dto\InstallerCode;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Attributes\WrittenBy;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Enums\Icon;
use App\Http\Attributes\Dialog;
use App\Http\Attributes\LeadingActionSignal;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Comments\Attributes\TakesComments;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Projects\Data\ApplyProjectTransferData;
use Domain\Projects\Data\BreakOffStorageOperationData;
use Domain\Projects\Data\ChangeProjectCopyData;
use Domain\Projects\Data\ChangeProjectDockerData;
use Domain\Projects\Data\ChangeProjectTestsData;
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
use Domain\Projects\Data\NoteLinkMachineData;
use Domain\Projects\Data\NoteProjectDockerActorData;
use Domain\Projects\Data\OpenProjectBundleData;
use Domain\Projects\Data\ProjectActionsData;
use Domain\Projects\Data\ProjectListItemData;
use Domain\Projects\Data\ProjectPageData;
use Domain\Projects\Data\ReconnectProjectStorageData;
use Domain\Projects\Data\RecordStorageInspectionData;
use Domain\Projects\Data\ShownLinkData;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Dto\CheckoutAssignment;
use Domain\Projects\Dto\CheckoutLocation;
use Domain\Projects\Dto\CreateProjectLeftoverData;
use Domain\Projects\Dto\CreateProjectStorageData;
use Domain\Projects\Dto\CreateStorageOperationData;
use Domain\Projects\Dto\DockerWriter;
use Domain\Projects\Dto\HostFolderAvailability;
use Domain\Projects\Dto\KnownMachine;
use Domain\Projects\Dto\LinkedFolder;
use Domain\Projects\Dto\ProjectSource;
use Domain\Projects\Dto\VolumeRoom;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Enums\BundleStatus;
use Domain\Projects\Enums\DockerAction;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Enums\ProjectState;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\RemovalLoss;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Enums\StoragePurpose;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Enums\TestsRunOn;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Events\ProjectCopyChanged;
use Domain\Projects\Events\ProjectCreated;
use Domain\Projects\Events\ProjectDeleted;
use Domain\Projects\Events\ProjectDockerAccessChanged;
use Domain\Projects\Events\ProjectFolderLinked;
use Domain\Projects\Events\ProjectFolderReleased;
use Domain\Projects\Events\ProjectGivenToChat;
use Domain\Projects\Events\ProjectRecordEvent;
use Domain\Projects\Events\ProjectTestsChoiceChanged;
use Domain\Projects\Events\ProjectUpdated;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Http\Dialogs\CloneRepositoryDialog;
use Domain\Projects\Http\Dialogs\DeleteProjectDialog;
use Domain\Projects\Http\Dialogs\GetFilesDialog;
use Domain\Projects\Http\Dialogs\ProjectDockerDialog;
use Domain\Projects\Http\Dialogs\SendFilesDialog;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Jobs\StorageJob;
use Domain\Projects\Models\Concerns\Api\ProjectRelationApi;
use Domain\Projects\Models\Concerns\AssertsNoRunningWork;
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
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $is_docker_allowed
 * @property string|null $joined_project_id
 * @property ClearableOption<string> $remote
 * @property string $short_name
 * @property ClearableOption<string> $branch
 * @property ClearableOption<string> $prepare_command
 * @property list<string> $also_send
 * @property TestsRunOn $tests_run_on
 * @property-read Collection<int, ProjectBackup> $backups
 * @property-read int|null $backups_count
 * @property-read Collection<int, ProjectCheckout> $checkouts
 * @property-read int|null $checkouts_count
 * @property-read Collection<int, FolderDocker> $dockerStores
 * @property-read int|null $docker_stores_count
 * @property-read Collection<int, ProjectFolderAgent> $folderAgents
 * @property-read int|null $folder_agents_count
 * @property-read ProjectStorage|null $folderStorage
 * @property-read Collection<int, ProjectStorage> $folderStorages
 * @property-read int|null $folder_storages_count
 * @property-read Collection<int, ProjectStorage> $foldersAwaitingAccess
 * @property-read int|null $folders_awaiting_access_count
 * @property-read Project|null $joinedProject
 * @property-read Collection<int, Project> $joinedProjects
 * @property-read int|null $joined_projects_count
 * @property-read ProjectBackup|null $lastBackup
 * @property-read StorageOperation|null $lastFill
 * @property-read StorageOperation|null $lastOperation
 * @property-read ProjectLink|null $link
 * @property-read Collection<int, ProjectLink> $links
 * @property-read int|null $links_count
 * @property-read ProjectStorage|null $newestVolumeStorage
 * @property-read Collection<int, StorageOperation> $operations
 * @property-read int|null $operations_count
 * @property-read StorageOperation|null $preparingOperation
 * @property-read Collection<int, ProjectStorage> $readySources
 * @property-read int|null $ready_sources_count
 * @property-read Collection<int, ProjectBackup> $recentBackups
 * @property-read int|null $recent_backups_count
 * @property-read Collection<int, ProjectCheckout> $recentCopies
 * @property-read int|null $recent_copies_count
 * @property-read Collection<int, StorageOperation> $recentMoves
 * @property-read int|null $recent_moves_count
 * @property-read Collection<int, ProjectTransfer> $recentTransfers
 * @property-read int|null $recent_transfers_count
 * @property-read Collection<int, ProjectStorage> $repositoryStorages
 * @property-read int|null $repository_storages_count
 * @property-read StorageOperation|null $runningBackup
 * @property-read Collection<int, StorageOperation> $runningOperations
 * @property-read int|null $running_operations_count
 * @property-read Collection<int, StorageLock> $storageLocks
 * @property-read int|null $storage_locks_count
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
 * @method static \App\Engine\Domains\ModelQuery<static> allowingFolderAgents()
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> havingFolderStorages()
 * @method static \App\Engine\Domains\ModelQuery<static> havingFoldersAwaitingAccess()
 * @method static \App\Engine\Domains\ModelQuery<static> havingRunningOperations()
 * @method static \App\Engine\Domains\ModelQuery<static> havingUncheckedFailedStorage()
 * @method static \App\Engine\Domains\ModelQuery<static> holdingCheckout(string $checkoutId)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingFolder(string $machine, string $folder, string $exceptId, string $userId)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingLinkOfDigest(string $digest)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> leastRecentlyTriedFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> linkedAt(string $folder)
 * @method static \App\Engine\Domains\ModelQuery<static> linkedByAgentsKeyDigest(string $digest)
 * @method static \App\Engine\Domains\ModelQuery<static> linkedByKeyDigest(string $digest)
 * @method static \App\Engine\Domains\ModelQuery<static> linkedToFolder()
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
 * @method static \App\Engine\Domains\ModelQuery<static> withFolderAgent(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> withFolderAgents(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> withFolderAt(string $location)
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withReadySource()
 * @method static \App\Engine\Domains\ModelQuery<static> withStorage(string $storageId)
 *
 * @mixin \Eloquent
 */
#[TakesComments]
#[Table('projects')]
#[Searchable('name')]
#[LeadingActionSignal]
#[SequenceNumber('number')]
#[ReloadSignal(ProjectRecordEvent::class)]
#[FoundAs(Icon::Project, 'projects.search.project')]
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
#[WrittenBy]
final class Project extends RootModel implements
    ActionableRecord,
    AddressedRecord,
    ApiRecordProvider,
    ListedRecord,
    ReadableRecord,
    SearchableRecord
{
    use AssertsNoRunningWork;
    use BelongsToOneActor;
    use MatchesNumber;
    use MatchesWords;
    use ProjectRelationApi;

    /**
     * The relations that say how the project is connected: the folder it is linked to, its own folder and its newest copy.
     */
    public const array CONNECTION = ['link', 'folderStorage', 'newestVolumeStorage'];

    protected const string WORDS_COLUMN = 'name';

    /**
     * The values a new project starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_docker_allowed' => true,
        'tests_run_on' => TestsRunOn::YourMachines,
        'prepare_command' => Option::NONE,
        'also_send' => '[]',
    ];

    /**
     * The preparation command and private paths belong to the owner's copy settings.
     */
    protected $hidden = ['prepare_command'];

    /**
     * @column also_send list<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'prepare_command' => ClearableOption::class,
            'also_send' => 'array',
            'is_docker_allowed' => 'boolean',
            'tests_run_on' => TestsRunOn::class,
            'remote' => ClearableOption::class,
            'branch' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new project with the next project number; refused for a folder where the installation has no host folders.
     *
     * @param  Actor  $actor
     * @param  HostFolderAvailability  $hostFolders
     * @param  CreateProjectData  $data
     * @param  Option<string>  $id  the id the project gets
     * @return self
     */
    public static function create(
        Actor $actor,
        HostFolderAvailability $hostFolders,
        CreateProjectData $data,
        Option $id = new None(),
    ): self {
        if ($data->folder->isDefined()) {
            self::assertHostFoldersAvailable($hostFolders);
        }

        $project = new self();

        foreach ($id as $given) {
            $project->id = $given;
        }

        $project->setActor($actor);

        $project->fillFromData($data);

        $project->short_name = $project->freeLetters();

        $project->save();

        $project->raise(new ProjectCreated($project->id, $project->number));

        if ($data->folder->isEmpty()) {
            $project->issueLinkCode($actor);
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
     * Keeps where the tests of the project may run, and raises its update event when that changed.
     */
    public function changeTestsRunOn(ChangeProjectTestsData $data): void
    {
        if ($this->tests_run_on->is($data->runsOn)) {
            return;
        }

        $this->tests_run_on = $data->runsOn;

        $this->save();

        $this->raise(new ProjectTestsChoiceChanged($this->id, $this->number));
    }

    /**
     * Gives the project to the chat, with the address its repository has now.
     */
    public function giveTo(string $inboxId, Actor $user): void
    {
        $this->raise(
            new ProjectGivenToChat($this->id, $this->number, $inboxId, $user->actorId(), $this->cloneAddress()),
        );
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
     * Gives the project a link waiting on a new one-time code of the user, or makes the link it has wait on one again.
     */
    public function issueLinkCode(Actor $user): void
    {
        foreach ($this->pendingLink() as $link) {
            $link->waitOnNewCode($this);

            $link->noteAskedBy($user);

            return;
        }

        $this->createLink()->noteAskedBy($user);
    }

    /**
     * Saves the command and ignored files to use for future machine copies.
     */
    public function changeCopy(Actor $actor, ChangeProjectCopyData $data, UserActorType $users): void
    {
        self::assertChangesCopies($actor, $users);

        $this->fillFromData($data);

        $this->save();

        $this->raise(new ProjectCopyChanged($this->id, $this->number));
    }

    /**
     * Links the project to the folder its link script reported, and takes it as the project's folder when it has none; a
     * project made for the link joins the project that already holds that folder instead.
     *
     * @param  LinkProjectFolderData  $data
     * @return ProjectLink
     */
    public function linkFolder(LinkProjectFolderData $data): ProjectLink
    {
        $pending = $this->pendingLink()->getOrThrow(ProjectRefused::linkCodeRefused());
        $userId = $pending->linked_by_id->getOrElse($this->actor_id);
        $holder = self::query()->holdingFolder($data->machine, $data->folder, $this->id, $userId)->option();
        $previous = $this->links()->where('machine', $data->machine)->option();

        $link = $previous->getOrElse($pending);

        $link->updateWith($this, $pending, $data);

        if ($holder->isDefined()) {
            $this->joined_project_id = $holder->get()->id;

            $this->save();

            $this->raise(new ProjectFolderLinked($this->id, $this->number));

            return $link;
        }

        if ($this->hasFolderStorage()) {
            return $link;
        }

        $storage = $this->createStorage(CreateProjectStorageData::ofFolder($data->folder));

        $this->name = basename($storage->location);
        $this->short_name = $this->freeLetters();

        $this->save();

        $this->raise(new ProjectFolderLinked($this->id, $this->number));

        return $link;
    }

    /**
     * Notes on the user's links to the folder the machine a program connected from there.
     */
    public function noteLinkMachine(NoteLinkMachineData $data): void
    {
        $links = $this->linksAt($data->folder, $data->userId);

        if ($links->isEmpty()) {
            return;
        }

        $isOnlyMachine = $this->holdsFolderAlone($data);

        foreach ($links as $link) {
            $link->noteMachine($this, $data, $isOnlyMachine);
        }
    }

    /**
     * Whether no link of the user shows that another machine holds the folder: none has another mark, and those without
     * a mark all name one machine.
     */
    private function holdsFolderAlone(NoteLinkMachineData $data): bool
    {
        $links = ProjectLink::queryUnder(self::query())->toFolderOf($data->folder, $data->userId)->get();
        $unmarked = $links->filter(static fn (ProjectLink $link): bool => $link->machine_mark->isEmpty());
        $names = $unmarked->flatMap(static fn (ProjectLink $link): array => [...$link->machineNameKey()])->unique();

        return $names->count() <= 1
            && $links->every(static fn (ProjectLink $link): bool => ! $link->isMarkedOtherThan($data->machineMark));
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
     * Ends the work of agents on the server in the linked folder the page showed.
     */
    public function stopFolderAgents(ShownLinkData $shown): void
    {
        if ($this->hasLinkShownAs($shown)) {
            $this->getLink()->stopAgents($this);
        }
    }

    /**
     * Keeps the files of the linked folder the page showed on the machine of the link, where agents work through a
     * driver in a terminal there.
     */
    public function keepLinkedFiles(ShownLinkData $shown): void
    {
        if ($this->hasLinkShownAs($shown)) {
            $this->getLink()->keepFiles($this);
        }
    }

    /**
     * Ends the link with the folder the page showed.
     */
    public function unlinkFolder(ShownLinkData $shown): void
    {
        if ($this->hasLinkShownAs($shown)) {
            $this->getLink()->unlinkFolder($this);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $this->assertNoWork();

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
    public function endCheckoutsOf(Actor $actor): void
    {
        foreach ($this->getActiveCheckoutsOf($actor) as $checkout) {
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
            $operation->giveUp($this, $storage);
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

        $operation->keepResult($this, $storage, $data->result);

        match ($data->state->status) {
            StorageOperationStatus::Running => null,
            StorageOperationStatus::Done => $this->finishWork($operation, $storage),
            StorageOperationStatus::Failed => $operation->giveUp($this, $storage),
        };
    }

    /**
     * Reserves a new volume of its own for one try of an import, with the work that makes it, and gives back the work of
     * filling it; an earlier try's volume, whatever it holds, is left as it is.
     */
    public function reserveImportDestination(VolumeRoom $room): StorageOperation
    {
        $preparing = $this->startVolumeWork(StoragePurpose::Repository, $room, StorageOperationType::PrepareVolume);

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
     * while another actor has a turn in it, in a folder around it or in one inside it.
     */
    public function lockStorage(ProjectStorage $storage, Actor $actor, CreateStorageLockData $data): StorageLock
    {
        $storage->assertLockableBy($actor);

        foreach ($storage->firstLocksOf($actor->actorId()) as $held) {
            $held->beginTurn();

            return $held;
        }

        return $this->createStorageLock($storage, $actor, $data);
    }

    /**
     * Lets others have a turn in every folder of the project the actor writes in, while its commands go on.
     *
     * @param  Actor  $actor
     * @return list<StorageLock>
     */
    public function endLockTurnsOf(Actor $actor): array
    {
        $locks = $this->getStorageLocksOfActor($actor->actorId())->values()->all();

        foreach ($locks as $lock) {
            $lock->endTurn();
        }

        if ($locks !== []) {
            $this->raise(new ProjectFolderReleased($this->id, $this->number));
        }

        return $locks;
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

        if ($locks !== []) {
            $this->raise(new ProjectFolderReleased($this->id, $this->number));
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

        foreach ($storage->firstRunningOperation() as $running) {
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
        foreach ($storage->allRunningUnlinks() as $started) {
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
     * Adds the branch transfer that will supply a separate copy of the project.
     */
    public function addBundle(OpenProjectBundleData $data): ProjectBundle
    {
        $bundle = ProjectBundle::create($this, $data);

        if ($data->source->is(BundleSource::SnapshotDepot)) {
            $this->moveSnapshotExtras($bundle, $data);
        } elseif ($data->source->sendsPrivateFiles() && $this->also_send !== []) {
            $extras = ProjectBundle::create($this, $data, isPrivate: true);

            $bundle->attachExtras($extras);
        }

        return $bundle;
    }

    /**
     * Keeps the verified private files with the destination run of the same snapshot.
     */
    private function moveSnapshotExtras(ProjectBundle $bundle, OpenProjectBundleData $data): void
    {
        $commit = Option::given($data->requestedCommit)->getOrThrow(ProjectRefused::bundleOwner());
        $bundles = ProjectBundle::queryUnder(self::query()->whereKey($this->id));

        $snapshot = (clone $bundles)->where('source', BundleSource::Snapshot)->where('commit', $commit)
            ->where('status', BundleStatus::Ready)->latest('id')->option()->getOrThrow(ProjectRefused::bundleOwner());

        foreach ($snapshot->extras_bundle_id as $id) {
            $extras = $bundles->whereKey($id)->firstOrFail();

            $extras->movePrivateFilesTo($bundle);

            $bundle->attachExtras($extras);
        }
    }

    /**
     * The newest commit the project's Git store kept: the last one this run sent or received, else that of any run. A run
     * that has this commit only sends what came after it.
     *
     * @param  string  $runId
     * @return Option<string>
     */
    public function lastBundledCommit(string $runId): Option
    {
        $projects = self::query()->whereKey($this->id);
        $kept = ProjectBundle::queryUnder($projects)->keptInStore()->latest('id');

        return (clone $kept)->forRun($runId)
            ->option()
            ->orElse($kept->option())
            ->flatMap(static fn (ProjectBundle $bundle): Option => $bundle->commit);
    }

    /**
     * The work that backs up the source, refused while other work goes on in it.
     */
    public function startBackupOf(ProjectStorage $source): StorageOperation
    {
        $source->assertNoWork();

        return $this->createOperation($source, CreateStorageOperationData::of(StorageOperationType::Backup));
    }

    /**
     * The actor's new checkout and the work that prepares it, after the one it has in this project ends: on the
     * project's own folder, refused while another actor writes in it, or on a separate copy in a new volume. A child
     * agent's copy is made from the checkout its parent works in, any other from the project's folder.
     *
     * @param  Actor  $actor
     * @param  CreateProjectCheckoutData  $data
     * @param  VolumeRoom  $room
     * @param  Option<ProjectCheckout>  $parent
     * @param  Option<CheckoutAssignment>  $assignment  what a child agent has its copy for
     * @return ProjectCheckout
     */
    public function startCheckoutFor(
        Actor $actor,
        CreateProjectCheckoutData $data,
        VolumeRoom $room,
        Option $parent = new None(),
        Option $assignment = new None(),
    ): ProjectCheckout {
        $this->endCheckoutsOf($actor);

        $source = $parent
            ->map(static fn (ProjectCheckout $checkout): ProjectStorage => $checkout->repositoryStorage())
            ->getOrCall($this->sourceForCheckout(...));

        $operation = match ($data->mode) {
            FolderMode::ProjectFolder => $this->folderCheckoutFor($actor->actorId(), $source),
            FolderMode::SeparateCopy => $this->startVolumeWork(
                StoragePurpose::SeparateCopy,
                $room,
                StorageOperationType::PrepareCheckout,
            ),
            FolderMode::Worktree => $this->startVolumeWork(
                StoragePurpose::Worktree,
                $room,
                StorageOperationType::PrepareCheckout,
            ),
        };

        return ProjectCheckout::create(
            $this,
            $actor,
            $source,
            $operation,
            $data,
            $assignment,
        );
    }

    /**
     * Has the actor read the project's own folder, brought to its newest commit first. It writes nothing there, so any
     * number may read it, also while someone works in it.
     *
     * @param  Actor  $reader
     * @param  CheckoutLocation  $location
     * @return ProjectCheckout
     */
    public function startReadingFor(Actor $reader, CheckoutLocation $location): ProjectCheckout
    {
        $this->endCheckoutsOf($reader);

        $source = $this->checkoutSource();
        $work = CreateStorageOperationData::of(StorageOperationType::PrepareCheckout);

        return ProjectCheckout::create(
            $this,
            $reader,
            $source,
            $this->createOperation($source, $work),
            CreateProjectCheckoutData::fromFolderMode(FolderMode::ProjectFolder),
            new Some($location),
        );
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
     * @param  VolumeRoom  $room
     * @param  ApplyProjectTransferData  $data
     * @return Option<ProjectTransfer>
     */
    public function startTransfer(
        ProjectTransfer $transfer,
        VolumeRoom $room,
        ApplyProjectTransferData $data,
    ): Option {
        if ($transfer->isApplied()) {
            return None::create();
        }

        $operation = $this->transferWorkFor($transfer, $room);

        $transfer->apply($this, $operation, $data);

        return new Some($transfer);
    }

    /**
     * Clones the project's repository on the branch into a volume, for a project whose files are only on the user's
     * machine; the folder there is not touched. The clone that goes on already when it is requested again; refused
     * without a repository, or once the project has files here.
     *
     * @param  VolumeRoom  $room
     * @param  CloneProjectRepositoryData  $data
     * @param  Actor  $starter
     * @param  Option<string>  $connectedAddress  where its repository is on a server the starter connected
     * @return StorageOperation
     */
    public function startClone(
        VolumeRoom $room,
        CloneProjectRepositoryData $data,
        Actor $starter,
        Option $connectedAddress = new None(),
    ): StorageOperation {
        $this->assertWithoutFiles();

        foreach ($this->runningClone() as $running) {
            return $running;
        }

        $this->fillFromData($data);

        $this->remote = $connectedAddress->orElse($this->cloneAddress())->getOrThrow(ProjectRefused::noRepository());

        $this->save();

        return $this->startRepository($room, $starter);
    }

    /**
     * Writes down a volume for the project's files and the work that makes it, with an empty repository in it when nothing
     * brings the project's history; the volume it has already when it is requested again.
     */
    public function prepareVolume(VolumeRoom $room): StorageOperation
    {
        $preparing = $this->findPreparingOperation();

        if ($preparing->isDefined()) {
            return $preparing->get();
        }

        $type = $this->startsEmptyRepository()
            ? StorageOperationType::PrepareRepository
            : StorageOperationType::PrepareVolume;

        $operation = $this->startVolumeWork(StoragePurpose::Repository, $room, $type);

        $this->cancelUnusedLink();

        return $operation;
    }

    /**
     * Makes a volume for the project's files with a clone of its remote in it, or an empty Git repository without one;
     * the project's files are there from then on. The remote is read as the starter may read it.
     */
    public function startRepository(VolumeRoom $room, Actor $starter): StorageOperation
    {
        $type = StorageOperationType::PrepareRepository;
        $operation = $this->startVolumeWork(StoragePurpose::Repository, $room, $type, new Some($starter->actorId()));

        $this->cancelUnusedLink();

        return $operation;
    }

    /**
     * Makes the repository that could not be made once more, in the same volume, read as the starter may read it.
     *
     * @param  VolumeRoom  $room
     * @param  Actor  $starter
     * @return StorageOperation
     *
     * @throws ProjectRefused when making it did not fail
     */
    public function retryRepository(VolumeRoom $room, Actor $starter): StorageOperation
    {
        $failed = $this->failedRepository();

        self::assertCapacityFor($room);

        $storage = $this->getStorage($failed->storage_id);

        $storage->prepareAgain($this);

        $data = CreateStorageOperationData::of(
            StorageOperationType::PrepareRepository,
            $room->neededBytes,
            new Some($starter->actorId()),
        );

        return $this->createOperation($storage, $data);
    }

    /**
     * The newest work on the storage, which was to make the repository and failed.
     *
     * @return StorageOperation
     *
     * @throws ProjectRefused when making the repository did not fail
     */
    public function failedRepository(): StorageOperation
    {
        return Option::fromValue($this->lastOperation)
            ->filter(static fn (StorageOperation $work): bool => $work->hasFailedRepository())
            ->getOrThrow(ProjectRefused::repositoryNotFailed());
    }

    /**
     * The work that restores the backup into a new volume beside the current files, keeping the room it needs on a disk
     * with that space; the same work while it still goes on.
     */
    public function startRestoreOf(
        ProjectBackup $backup,
        VolumeRoom $room,
    ): StorageOperation {
        $backup->assertRestorable();

        foreach ($backup->restore_operation_id->filter($this->hasRunningOperation(...)) as $runningId) {
            return $this->getRunningOperation($runningId);
        }

        return $this->startVolumeWork(StoragePurpose::Restore, $room, StorageOperationType::Restore);
    }

    /**
     * The work that restores a backup into a new volume that is the project's files from the start, keeping the room it
     * needs on a disk with that space.
     */
    public function startRestoreAsFiles(VolumeRoom $room): StorageOperation
    {
        return $this->startVolumeWork(StoragePurpose::Repository, $room, StorageOperationType::Restore);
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
     * Notes on the folder's own Docker store, made the first time it is requested, that the actor uses it.
     */
    public function noteDockerActor(ProjectStorage $storage, NoteProjectDockerActorData $data): FolderDocker
    {
        $store = $this->requestedDockerStoreOf($storage);

        $store->noteActor($data);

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
     * The work that copies the project's current files into a new volume, keeping the room it needs on a disk with that
     * space; refused while an agent writes in them.
     *
     * @param  VolumeRoom  $room
     * @return StorageOperation
     */
    public function startCopyOfSource(VolumeRoom $room): StorageOperation
    {
        $this->checkoutSource()->assertNotHeld();

        return $this->startCopyWork($room, StorageOperationType::Copy);
    }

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
     * The projects made for a link that joined this one, each keeping its own link.
     *
     * @return HasMany<self, $this>
     */
    public function joinedProjects(): HasMany
    {
        return $this->hasMany(self::class, 'joined_project_id');
    }

    /**
     * The project's link to a folder on the user's machine, when it has one.
     *
     * @return HasOne<ProjectLink, $this>
     */
    public function link(): HasOne
    {
        return $this->hasOne(ProjectLink::class, 'project_id')->oldest('id');
    }

    /**
     * The separate folder links of this project, including a link that still waits on its code.
     *
     * @return HasMany<ProjectLink, $this>
     */
    public function links(): HasMany
    {
        return $this->hasMany(ProjectLink::class, 'project_id')->oldest('id');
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
        return $this->hasOne(StorageOperation::class, 'project_id')->makingVolume()->notFailed();
    }

    /**
     * The folders and volumes that hold the project's own repository.
     *
     * @return HasMany<ProjectStorage, $this>
     */
    public function repositoryStorages(): HasMany
    {
        return $this->hasMany(ProjectStorage::class, 'project_id')->repository();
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
     * @param  Actor  $actor
     * @return HasMany<ProjectCheckout, $this>
     */
    public function activeCheckoutsOf(Actor $actor): HasMany
    {
        return $this->hasMany(ProjectCheckout::class, 'project_id')->forActor($actor->actorId())->notEnded();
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
     * The newest try to fill the project from the source of its import.
     *
     * @return HasOne<StorageOperation, $this>
     */
    public function lastFill(): HasOne
    {
        return $this->hasOne(StorageOperation::class, 'project_id')->filling()->latest('id');
    }

    /**
     * The newest moves of files to or from the user's machine that finished, as many as the page shows.
     *
     * @return HasMany<ProjectTransfer, $this>
     */
    public function recentTransfers(): HasMany
    {
        return $this->hasMany(ProjectTransfer::class, 'project_id')
            ->completed()
            ->latest('updated_at')
            ->limit(ProjectPageData::MOMENT_MAXIMUM);
    }

    /**
     * The newest separate copies an agent got, as many as the page shows.
     *
     * @return HasMany<ProjectCheckout, $this>
     */
    public function recentCopies(): HasMany
    {
        return $this->hasMany(ProjectCheckout::class, 'project_id')
            ->separateCopy()
            ->latest()
            ->limit(ProjectPageData::MOMENT_MAXIMUM);
    }

    /**
     * The newest written backups, as many as the page shows.
     *
     * @return HasMany<ProjectBackup, $this>
     */
    public function recentBackups(): HasMany
    {
        return $this->hasMany(ProjectBackup::class, 'project_id')
            ->withLocation()
            ->latest()
            ->limit(ProjectPageData::MOMENT_MAXIMUM);
    }

    /**
     * The newest work that copied or restored the files and finished, as many as the page shows.
     *
     * @return HasMany<StorageOperation, $this>
     */
    public function recentMoves(): HasMany
    {
        return $this->hasMany(StorageOperation::class, 'project_id')
            ->finishedMove()
            ->latest('updated_at')
            ->limit(ProjectPageData::MOMENT_MAXIMUM);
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
     * Whether a volume made now holds a repository of its own, as no machine or remote brings one.
     */
    private function startsEmptyRepository(): bool
    {
        return ! $this->isLinked() && $this->remote->isEmpty();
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
     * When it was last sent to a machine, in words; none when none of its recent transfers sent it.
     *
     * @return Option<string>
     */
    public function lastSentLine(): Option
    {
        if ($this->recentTransfers->isEmpty()) {
            return new Some(__('projects.page.places.never_sent'));
        }

        $sent = $this->recentTransfers->first(static fn (
            ProjectTransfer $transfer,
        ): bool => $transfer->direction->is(
            TransferDirection::Send,
        ));

        return Option::fromValue($sent)
            ->map(static fn (ProjectTransfer $transfer): string => trans_choice(
                'projects.page.places.last_sent',
                $transfer->countChosen(),
                ['time' => $transfer->updated_at?->ago()],
            ));
    }

    /**
     * What removing the project loses.
     */
    private function lossOfRemoval(): RemovalLoss
    {
        $holdsFiles = $this->storages->contains(
            static fn (ProjectStorage $storage): bool => $storage->isReadyVolume(),
        );

        if ($holdsFiles) {
            return RemovalLoss::FilesLost;
        }

        if ($this->hasFolder()) {
            return RemovalLoss::FolderStays;
        }

        return RemovalLoss::NothingLost;
    }

    /**
     * What removing the project loses, in words.
     */
    public function removalLoss(): string
    {
        return match ($this->lossOfRemoval()) {
            RemovalLoss::FilesLost => __('projects.page.removal.files_lost'),
            RemovalLoss::FolderStays => __('projects.page.removal.folder_stays'),
            RemovalLoss::NothingLost => __('projects.page.removal.nothing_lost'),
        };
    }

    /**
     * The newest try of its import, which failed.
     *
     * @return StorageOperation
     *
     * @throws ProjectRefused when it did not fail
     */
    public function failedImport(): StorageOperation
    {
        return Option::fromValue($this->lastFill)
            ->filter(static fn (StorageOperation $fill): bool => $fill->hasFailed())
            ->getOrThrow(ProjectRefused::importNotFailed());
    }

    /**
     * The jobs that go on once the work ended or made a volume: those that fill it, and those of the checkouts that
     * waited for its files.
     *
     * @param  StorageOperation  $operation
     * @return list<StorageJob>
     */
    public function jobsAfter(StorageOperation $operation): array
    {
        return [...$this->fillJobsAfter($operation), ...$this->checkoutJobsAfter($operation)];
    }

    /**
     * The jobs that bring files into the volume the work just made; none after other work.
     *
     * @param  StorageOperation  $made
     * @return list<StorageJob>
     */
    private function fillJobsAfter(StorageOperation $made): array
    {
        if (! $made->hasMadeVolume()) {
            return [];
        }

        $fills = $this->getStorage($made->storage_id)->allRunningFills();

        return $fills->map(fn (StorageOperation $fill): StorageJob => $fill->jobOf($this))->values()->all();
    }

    /**
     * The jobs of the checkouts that waited for the files of the work's storage, once those are made or could not be.
     *
     * @param  StorageOperation  $ended
     * @return list<StorageJob>
     */
    private function checkoutJobsAfter(StorageOperation $ended): array
    {
        if (! $ended->endsMakingFiles()) {
            return [];
        }

        $source = $this->getStorage($ended->storage_id);

        if ($source->isBeingMade()) {
            return [];
        }

        $jobs = [];

        foreach ($source->preparingCheckouts()->inPartsById() as $checkout) {
            $jobs[] = new PrepareProjectCheckout($this->id, $checkout->operation_id);
        }

        return $jobs;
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

        $this->firstReadySource()->forAll(static fn (ProjectStorage $source) => $source->assertNotHeld());

        $this->useStorage($storage);

        return $storage;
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

        if ($isWorkedIn) {
            return ProjectState::Ready;
        }

        return ProjectState::NoServerFiles;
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
        return $this->shownLink()->map(static fn (ProjectLink $link): int => $link->codeEnd())->getOrElse(0);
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
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProjectResource
    {
        return ProjectResource::from($this);
    }

    /**
     * The head of the project's page: its name, its number and, added to it, its menu. The page reads its sections itself.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return RecordReaderData::titled($this->name)
            ->withIcon(Icon::Project)
            ->withMeta(__('projects.from_project.with_meta', ['number' => $this->number]));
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
        return $this->pendingLink()->flatMap(static fn (ProjectLink $link): Option => $link->codeExpiry());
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
        return $this->linkCode()->map(self::linkCommandFor(...));
    }

    /**
     * The one-time code the project's link waits on; none once it waits on no code.
     *
     * @return Option<string>
     */
    public function linkCode(): Option
    {
        return $this->pendingLink()->flatMap(static fn (ProjectLink $link): Option => $link->oneTimeCode());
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
     * Where the journal itself clones and refreshes the files it keeps, never what a folder agents write in says; none for
     * a project without a repository elsewhere.
     *
     * @return Option<string>
     */
    public function keptRemote(): Option
    {
        return Option::fromOption($this->remote)->orElse($this->cloneAddress());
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
        if ($this->remote->isEmpty()) {
            return new None();
        }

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
     * {@inheritDoc}
     *
     * @param  string  $folder
     * @param  string  $userId
     * @param  Option<string>  $machineName
     * @param  Option<string>  $machineMark
     * @return bool
     */
    public function isLinkedTo(
        string $folder,
        string $userId,
        Option $machineName = new None(),
        Option $machineMark = new None(),
    ): bool {
        $machine = new KnownMachine($machineName, $machineMark);

        return $this->linksAt($folder, $userId)->contains(
            static fn (ProjectLink $link): bool => $link->knownMachine()->isSameAs($machine),
        );
    }

    /**
     * The user's links to the folder, its own and those of the projects that joined it.
     *
     * @param  string  $folder
     * @param  string  $userId
     * @return Collection<int, ProjectLink>
     */
    private function linksAt(string $folder, string $userId): Collection
    {
        $joined = $this->joinedProjects()->with('links')->get()->flatMap(
            static fn (self $project): Collection => $project->links,
        );

        return $this->links()->get()->concat($joined)->filter(
            fn (ProjectLink $link): bool => $link->folder->isSameAs(new Some($folder))
                && $link->linked_by_id->getOrElse($this->actor_id) === $userId,
        );
    }

    /**
     * {@inheritDoc}
     */
    public function keyUser(): string
    {
        return $this->shownLink()->flatMap(static fn (ProjectLink $link): Option => $link->linked_by_id)
            ->getOrElse($this->actor_id);
    }

    /**
     * The folder the project is linked to, with the key of that link; none while it is linked to none.
     *
     * @return Option<LinkedFolder>
     */
    public function confirmedFolder(): Option
    {
        return $this->shownLink()->flatMap(static fn (ProjectLink $link): Option => $link->confirmedFolder());
    }

    /**
     * The folder of the project's link whose key has the digest; none while that link has no folder.
     *
     * @param  string  $digest
     * @return Option<LinkedFolder>
     */
    public function folderOfKey(string $digest): Option
    {
        return $this->links()
            ->forKeyDigest($digest)
            ->option()
            ->flatMap(static fn (ProjectLink $link): Option => $link->confirmedFolder());
    }

    /**
     * The line the user runs in a folder to link it and open the journal there at once, while the project's link waits on
     * its code.
     *
     * @return Option<string>
     */
    public function linkAndOpenCommand(): Option
    {
        return $this->pendingLink()
            ->flatMap(static fn (ProjectLink $link): Option => $link->oneTimeCode())
            ->map(self::linkAndOpenCommandFor(...));
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses the settings of copies to anyone but a user.
     */
    private static function assertChangesCopies(Actor $actor, UserActorType $users): void
    {
        if (! $users->includes($actor)) {
            throw ProjectRefused::copySettingsUserOnly();
        }
    }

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
    private static function assertCapacityFor(VolumeRoom $room): void
    {
        $sums = self::query()->withSum('runningOperations', 'reserved_bytes');
        $kept = (int) $sums->toBase()->newQuery()->fromSub($sums, 'projects')->sum('running_operations_sum_reserved_bytes');

        $room->assertFitsBeside($kept);
    }

    /**
     * Refuses letters another project has already.
     */
    private function assertLettersFree(): void
    {
        if ($this->isDirty('short_name') && $this->hasLettersOfAnother()) {
            throw ProjectRefused::lettersTaken($this->short_name);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The folder link that waits for the next machine to report.
     *
     * @return Option<ProjectLink>
     */
    private function pendingLink(): Option
    {
        if ($this->relationLoaded('link') && $this->link?->status->is(ProjectLinkStatus::Waiting)) {
            return new Some($this->link);
        }

        return $this->links()->waitingForMachine()->option();
    }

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
     * Whether the project still has the link the page showed; refused without a link.
     */
    private function hasLinkShownAs(ShownLinkData $shown): bool
    {
        $this->assertHasLink();

        return $this->getLink()->isShownAs($shown);
    }

    /**
     * What follows once the work is done; files that were sent are used, unless they went into a separate copy.
     */
    private function finishWork(StorageOperation $operation, ProjectStorage $storage): void
    {
        if ($operation->sendsCurrentFiles()) {
            $this->useStorage($storage);
        }

        $operation->finish($this, $storage);
    }

    /**
     * The letters made from the project's name that no other project has.
     */
    private function freeLetters(): string
    {
        for ($group = 0; ; $group++) {
            $choices = ProjectLetters::choicesOf($this->name, $group);
            $others = self::query()->whereKeyNot($this->id)->whereIn('short_name', $choices);

            foreach (array_diff($choices, $others->pluck('short_name')->all()) as $free) {
                return $free;
            }
        }
    }

    /**
     * Whether another project is known by the same letters.
     */
    private function hasLettersOfAnother(): bool
    {
        return self::query()->whereKeyNot($this->id)->where('short_name', $this->short_name)->exists();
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
     * The folder a new checkout is made from: the ready one, else the repository that is being made or could not be
     * made, so the checkout waits for it or fails with its reason.
     */
    private function sourceForCheckout(): ProjectStorage
    {
        foreach ($this->firstReadySource() as $ready) {
            return $ready;
        }

        return $this->repositoryStorages()->latest('id')->option()
            ->filter(static fn (ProjectStorage $storage): bool => $storage->unfinishedMaking()->isDefined())
            ->getOrThrow(ProjectRefused::sourceUnreachable());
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
        $source->assertNotHeldByOthers($actorId);

        return $this->createOperation($source, CreateStorageOperationData::of(StorageOperationType::PrepareCheckout));
    }

    /**
     * A new volume storage of the project and the work that fills it, keeping the room it needs on a disk with that space.
     *
     * @param  StoragePurpose  $purpose
     * @param  VolumeRoom  $room
     * @param  StorageOperationType  $type
     * @param  Option<string>  $starterActorId  who started it, for work that reads something as that actor
     * @return StorageOperation
     */
    private function startVolumeWork(
        StoragePurpose $purpose,
        VolumeRoom $room,
        StorageOperationType $type,
        Option $starterActorId = new None(),
    ): StorageOperation {
        self::assertCapacityFor($room);

        $storage = $this->createStorage(CreateProjectStorageData::ofVolume($room->reservationFor($purpose)));

        $data = CreateStorageOperationData::of($type, $room->neededBytes, $starterActorId);

        return $this->createOperation($storage, $data);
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
     * @param  VolumeRoom  $room
     * @return Option<StorageOperation>
     */
    private function transferWorkFor(
        ProjectTransfer $transfer,
        VolumeRoom $room,
    ): Option {
        if ($transfer->direction->is(TransferDirection::Get)) {
            return None::create();
        }

        if ($this->firstReadySource()->isEmpty()) {
            $work = $this->startVolumeWork(StoragePurpose::Move, $room, StorageOperationType::FirstTransfer);

            return new Some($work);
        }

        return new Some($this->startCopyWork($room, StorageOperationType::Transfer));
    }

    /**
     * Starts work that copies the project's current files into a new volume.
     */
    private function startCopyWork(
        VolumeRoom $room,
        StorageOperationType $type,
    ): StorageOperation {
        $source = $this->checkoutSource();
        $operation = $this->startVolumeWork(StoragePurpose::Move, $room, $type);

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
            foreach ($current->activeCheckouts()->inPartsById() as $checkout) {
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
        return ProjectLink::scriptCommand(route('installer.show', $code));
    }

    /**
     * The line that links a folder with the script of the code, which then opens the journal there.
     */
    private static function linkAndOpenCommandFor(string $code): string
    {
        $address = route('installer.show', [
            'code' => $code,
            InstallerCode::OPENS_JOURNAL => 1,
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
     * @param  string  $userId
     */
    #[Scope]
    protected function holdingFolder(
        Builder $query,
        string $machine,
        string $folder,
        string $exceptId,
        string $userId,
    ): void {
        $query->whereKeyNot($exceptId)
            ->whereNull('joined_project_id')
            ->whereHas('links', static function (Builder $link) use ($machine, $folder, $userId): void {
                $link->where('machine', $machine)->where('folder', $folder)->where('linked_by_id', $userId);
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
     * Keeps the projects linked to a folder on a user's machine.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function linkedToFolder(Builder $query): void
    {
        $query->whereHas('link', static fn (Builder $link): Builder => $link->whereNotNull('folder'));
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
        $query->whereHas('links', static function (Builder $link) use ($digest): void {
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
     * Keeps the projects in whose linked folder one of the actors may work.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function withFolderAgents(Builder $query, array $actorIds): void
    {
        $query->whereHas('folderAgents', static fn (Builder $agents): Builder => $agents->whereIn('actor_id', $actorIds));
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

        $query->where(
            static fn (Builder $holding): Builder => $holding->whereIn('id', $linked)->orWhereIn('id', $unjoined),
        );
    }

    /**
     * Keeps the projects linked to this very folder, on whatever machine.
     *
     * @param  Builder<self>  $query
     * @param  string  $folder
     */
    #[Scope]
    protected function linkedAt(Builder $query, string $folder): void
    {
        $query->whereHas('links', static function (Builder $link) use ($folder): void {
            $link->where('status', ProjectLinkStatus::Linked)->where('folder', $folder);
        });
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
    protected function holdingCheckout(Builder $query, string $checkoutId): void
    {
        $query->withWhereHas('checkouts', static fn ($checkouts) => $checkouts->whereKey($checkoutId));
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

        $query->whereHas('links', static function (Builder $link) use ($digest): void {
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
     * Keeps the projects that have a folder of the server.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function havingFolderStorages(Builder $query): void
    {
        $query->whereHas('folderStorages');
    }

    /**
     * Keeps the projects with a volume that waits for a check although making it failed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function havingUncheckedFailedStorage(Builder $query): void
    {
        $query->whereHas('storages', static fn (Builder $storages) => $storages->uncheckedAfterFailure());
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
     * Orders the projects by when their storage work was last tried, the longest ago first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function leastRecentlyTriedFirst(Builder $query): void
    {
        $query->withMin('runningOperations', 'updated_at')->orderBy('running_operations_min_updated_at')->oldest('id');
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
