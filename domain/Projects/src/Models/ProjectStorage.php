<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Docker\Dto\VolumeReservation;
use App\Engine\Docker\Enums\VolumeLabel;
use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Projects\StorageFormat;
use Carbon\CarbonImmutable;
use Domain\Projects\Data\MoveProjectStorageData;
use Domain\Projects\Data\ReconnectProjectStorageData;
use Domain\Projects\Data\StorageInspectionData;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Dto\CreateProjectStorageData;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Enums\StoragePurpose;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Events\ProjectStorageAccessAwaited;
use Domain\Projects\Events\ProjectStorageDeleted;
use Domain\Projects\Events\ProjectStorageDeletionCancelled;
use Domain\Projects\Events\ProjectStorageDeletionStarted;
use Domain\Projects\Events\ProjectStorageFilled;
use Domain\Projects\Events\ProjectStorageInspected;
use Domain\Projects\Events\ProjectStorageMadePrevious;
use Domain\Projects\Events\ProjectStorageMoved;
use Domain\Projects\Events\ProjectStoragePreparationFailed;
use Domain\Projects\Events\ProjectStoragePreparedAgain;
use Domain\Projects\Events\ProjectStorageReconnected;
use Domain\Projects\Events\ProjectStorageRemoved;
use Domain\Projects\Events\ProjectStorageSwitched;
use Domain\Projects\Events\ProjectStorageUnlinked;
use Domain\Projects\Events\ProjectStorageUpdated;
use Domain\Projects\Events\ProjectStorageVolumeFillAwaited;
use Domain\Projects\Events\ProjectStorageVolumeRecorded;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Concerns\Api\ProjectStorageRelationApi;
use Domain\Projects\Models\Concerns\AssertsNoRunningWork;
use Domain\Projects\Resources\ProjectStorageResource;
use Domain\Projects\Utils\FolderPath;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * One folder or volume that holds files of a project: where it is, which version of it the journal holds, and what the last check
 * found.
 *
 * @property string $id
 * @property string $project_id
 * @property StorageType $type
 * @property string $location
 * @property string $generation
 * @property ProjectStorageStatus $status
 * @property ClearableOption<int> $free_bytes
 * @property ClearableOption<int> $total_bytes
 * @property ClearableOption<string> $checked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<VolumeInspectionData> $volume
 * @property ClearableOption<string> $note
 * @property ClearableOption<string> $identity
 * @property StoragePurpose $purpose
 * @property int $format
 * @property-read Collection<int, ProjectCheckout> $activeCheckouts
 * @property-read int|null $active_checkouts_count
 * @property-read Collection<int, StorageOperation> $fills
 * @property-read int|null $fills_count
 * @property-read Collection<int, StorageOperation> $makingOperations
 * @property-read int|null $making_operations_count
 * @property-read Collection<int, ProjectCheckout> $preparingCheckouts
 * @property-read int|null $preparing_checkouts_count
 * @property-read Collection<int, StorageOperation> $repositoryPreparations
 * @property-read int|null $repository_preparations_count
 * @property-read Project $root
 * @property-read Collection<int, StorageOperation> $runningFills
 * @property-read int|null $running_fills_count
 * @property-read Collection<int, StorageOperation> $runningOperations
 * @property-read int|null $running_operations_count
 * @property-read Collection<int, StorageOperation> $runningUnlinks
 * @property-read int|null $running_unlinks_count
 * @property-read Collection<int, ProjectBackup> $testedBackups
 * @property-read int|null $tested_backups_count
 * @property-read Collection<int, ProjectCheckout> $unsharedCheckouts
 * @property-read int|null $unshared_checkouts_count
 * @property-read Collection<int, StorageOperation> $volumePreparations
 * @property-read int|null $volume_preparations_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> around(string $location)
 * @method static \App\Engine\Domains\ModelQuery<static> folder()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> ready()
 * @method static \App\Engine\Domains\ModelQuery<static> readyAs(string $generation)
 * @method static \App\Engine\Domains\ModelQuery<static> repository()
 * @method static \App\Engine\Domains\ModelQuery<static> uncheckedAfterFailure()
 * @method static \App\Engine\Domains\ModelQuery<static> volume()
 * @method static \App\Engine\Domains\ModelQuery<static> waitingForAccess()
 * @method static \App\Engine\Domains\ModelQuery<static> withLocation(string $location)
 *
 * @mixin \Eloquent
 */
#[Table('project_storage')]
final class ProjectStorage extends ChildModel
{
    use AssertsNoRunningWork;
    use ProjectStorageRelationApi;

    /**
     * {@inheritDoc}
     */
    protected $attributes = [
        'purpose' => StoragePurpose::Repository,
        'format' => StorageFormat::CURRENT,
        'status' => ProjectStorageStatus::NotChecked,
        'free_bytes' => None::class,
        'total_bytes' => None::class,
        'checked_at' => None::class,
        'identity' => None::class,
        'note' => None::class,
        'volume' => None::class,
    ];

    /**
     * @column volume \App\Engine\Options\ClearableOption<\App\Engine\Docker\Data\VolumeInspectionData>
     *
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'type' => StorageType::class,
            'purpose' => StoragePurpose::class,
            'status' => ProjectStorageStatus::class,
            'free_bytes' => ClearableOption::class,
            'total_bytes' => ClearableOption::class,
            'checked_at' => ClearableOption::class,
            'identity' => ClearableOption::class,
            'note' => ClearableOption::class,
            'volume' => ClearableOption::asCast(VolumeInspectionData::class),
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its project, for files that lie there already or go into a new volume. Raises the event for it.
     */
    public static function create(Project $project, CreateProjectStorageData $data): self
    {
        $storage = new self();

        $storage->setProject($project);

        $storage->fillFromData($data);

        $storage->save();

        $storage->raise(new ProjectStorageUpdated($project->id, $project->number));

        return $storage;
    }

    // ----------[ Mutations ]----------

    /**
     * Points to another place, as a new generation that was not checked yet.
     */
    public function moveTo(Project $project, MoveProjectStorageData $data): void
    {
        $this->fillFromData($data);

        $this->generation = $this->newUniqueId();
        $this->status = ProjectStorageStatus::NotChecked;

        $this->clearAll($this->free_bytes, $this->total_bytes, $this->checked_at, $this->identity, $this->note);

        $this->save();

        $this->raise(new ProjectStorageMoved($project->id, $project->number));
    }

    /**
     * Takes the folder at that path in place of the one that went missing or changed, not yet inspected. Raises the event for
     * it.
     */
    public function reconnect(Project $project, ReconnectProjectStorageData $data): void
    {
        $this->assertReconnectable();

        $this->location = $data->folder;
        $this->status = ProjectStorageStatus::NotChecked;

        $this->clearAll($this->free_bytes, $this->total_bytes, $this->checked_at, $this->identity, $this->note);

        $this->save();

        $this->raise(new ProjectStorageReconnected($project->id, $project->number));
    }

    /**
     * Writes down that the repository could not be made in the volume, so it holds no files. Raises the event for it.
     */
    public function failPreparation(Project $project): void
    {
        $this->status = ProjectStorageStatus::Failed;

        $this->save();

        $this->raise(new ProjectStoragePreparationFailed($project->id, $project->number));
    }

    /**
     * Takes up the volume whose repository could not be made once more, not yet checked. Raises the event for it.
     */
    public function prepareAgain(Project $project): void
    {
        $this->status = ProjectStorageStatus::NotChecked;

        $this->save();

        $this->raise(new ProjectStoragePreparedAgain($project->id, $project->number));
    }

    /**
     * Writes down that no new work uses the copy or volume while it is deleted.
     */
    public function startDeletion(Project $project): void
    {
        $this->status = ProjectStorageStatus::Deleting;

        $this->save();

        $this->raise(new ProjectStorageDeletionStarted($project->id, $project->number));
    }

    /**
     * Takes the copy or volume back into use after its delete was refused.
     */
    public function cancelDeletion(Project $project): void
    {
        $this->status = ProjectStorageStatus::Ready;

        $this->save();

        $this->raise(new ProjectStorageDeletionCancelled($project->id, $project->number));
    }

    /**
     * Takes the copy or volume away once its delete work is done. Raises the event for it.
     */
    public function finishDeletion(Project $project): void
    {
        $this->delete();

        $this->raise(new ProjectStorageDeleted($project->id, $project->number));
    }

    /**
     * Takes the folder, copy or volume away from the project. Raises the event for it.
     */
    public function deleteFor(Project $project): void
    {
        $this->delete();

        $this->raise(new ProjectStorageRemoved($project->id, $project->number));
    }

    /**
     * Makes the storage the project's current files. Raises the events for it.
     */
    public function makeCurrent(Project $project): void
    {
        $this->purpose = StoragePurpose::Repository;

        $this->save();

        $this->raise(new ProjectStorageSwitched($project->id, $project->number));
    }

    /**
     * Keeps the storage the project used before a switch, until it is deleted or unlinked.
     */
    public function makePrevious(Project $project): void
    {
        $this->purpose = StoragePurpose::Previous;

        $this->save();

        $this->raise(new ProjectStorageMadePrevious($project->id, $project->number));
    }

    /**
     * Writes down that no new work uses the folder while the journal's access to it ends. Raises the event for it.
     */
    public function unlink(Project $project): void
    {
        $this->status = ProjectStorageStatus::Unlinking;

        $this->save();

        $this->raise(new ProjectStorageUnlinked($project->id, $project->number));
    }

    /**
     * Writes down that the folder waits until the server gave the agents' Docker access to it. Raises the event for it.
     */
    public function awaitAccess(Project $project): void
    {
        $this->status = ProjectStorageStatus::WaitingForAccess;

        $this->save();

        $this->raise(new ProjectStorageAccessAwaited($project->id, $project->number));
    }

    /**
     * Keeps what an inspection found.
     */
    public function recordInspection(Project $project, StorageInspectionData $data): void
    {
        $isOfAnotherGeneration = $data->generation !== $this->generation;

        if ($this->isIgnored($isOfAnotherGeneration)) {
            return;
        }

        $this->status = $this->statusFound($data);
        $this->free_bytes = $data->freeBytes;
        $this->total_bytes = $data->totalBytes;
        $this->note = $data->note;

        if ($this->isReplaced($data)) {
            $this->note = __('projects.folder_check.replaced');
        }

        $this->identity = $this->identity->orElse($data->identity);

        $this->checked_at = now();

        $this->save();

        $this->raise(new ProjectStorageInspected($project->id, $project->number));
    }

    /**
     * The status an inspection leaves: a volume whose repository could not be made stays failed.
     */
    private function statusFound(StorageInspectionData $data): ProjectStorageStatus
    {
        if ($this->hasFailedPreparation()) {
            return ProjectStorageStatus::Failed;
        }

        if ($this->isReplaced($data)) {
            return ProjectStorageStatus::Changed;
        }

        return $data->status;
    }

    /**
     * Keeps the facts of the volume the journal made for this storage, which is ready from then on.
     */
    public function recordVolume(Project $project, VolumeInspectionData $volume): void
    {
        $this->volume = $volume;

        $this->status = ProjectStorageStatus::Ready;

        $this->save();

        $this->raise(new ProjectStorageVolumeRecorded($project->id, $project->number));
    }

    /**
     * Keeps the facts of its volume while it waits for its files from outside.
     */
    public function recordVolumeWaitingForFiles(Project $project, VolumeInspectionData $volume): void
    {
        $this->volume = $volume;
        $this->status = ProjectStorageStatus::WaitingForFiles;

        $this->save();

        $this->raise(new ProjectStorageVolumeFillAwaited($project->id, $project->number));
    }

    /**
     * Makes the storage ready once the work that filled it from outside ended well.
     */
    public function markFilled(Project $project): void
    {
        $this->status = ProjectStorageStatus::Ready;

        $this->save();

        $this->raise(new ProjectStorageFilled($project->id, $project->number));
    }

    /**
     * Keeps the facts of the storage's volume; one made to be filled from outside waits for its files, also after that
     * work failed.
     */
    public function keepVolume(Project $project, VolumeInspectionData $volume): void
    {
        if ($this->hasFills()) {
            $this->recordVolumeWaitingForFiles($project, $volume);

            return;
        }

        $this->recordVolume($project, $volume);
    }

    /**
     * Ends the work that waited to fill the storage from outside, as its volume will never be made, with why when known.
     *
     * @param  Project  $project
     * @param  Option<string>  $reason
     * @return void
     */
    public function failFills(Project $project, Option $reason = new None()): void
    {
        $data = UpdateStorageOperationData::failedWith($reason);

        foreach ($this->allRunningFills() as $fill) {
            $fill->updateWith($project, $data);
        }
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Project, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    /**
     * The locks the actor holds on the storage itself.
     *
     * @param  string  $actorId
     * @return HasMany<StorageLock, $this>
     */
    public function locksOf(string $actorId): HasMany
    {
        return $this->hasMany(StorageLock::class, 'storage_id')->forActor($actorId);
    }

    /**
     * The backups of the storage that were restored as a trial.
     *
     * @return HasMany<ProjectBackup, $this>
     */
    public function testedBackups(): HasMany
    {
        return $this->hasMany(ProjectBackup::class, 'storage_id')->restoreTested();
    }

    /**
     * The checkouts that still work in the storage.
     *
     * @return HasMany<ProjectCheckout, $this>
     */
    public function activeCheckouts(): HasMany
    {
        return $this->hasMany(ProjectCheckout::class, 'storage_id')->notEnded();
    }

    /**
     * The worktrees still worked in that share the repository of the storage.
     *
     * @return HasMany<ProjectCheckout, $this>
     */
    public function activeWorktrees(): HasMany
    {
        return $this->hasMany(ProjectCheckout::class, 'source_id')->worktreesOf($this->id)->notEnded();
    }

    /**
     * The checkouts ever made in the storage, leaving out the shares of them.
     *
     * @return HasMany<ProjectCheckout, $this>
     */
    public function unsharedCheckouts(): HasMany
    {
        return $this->hasMany(ProjectCheckout::class, 'storage_id')->notShared();
    }

    /**
     * The work still going on in the storage.
     *
     * @return HasMany<StorageOperation, $this>
     */
    public function runningOperations(): HasMany
    {
        return $this->hasMany(StorageOperation::class, 'storage_id')->running();
    }

    /**
     * The work still going on that ends the journal's access to the storage.
     *
     * @return HasMany<StorageOperation, $this>
     */
    public function runningUnlinks(): HasMany
    {
        return $this->hasMany(StorageOperation::class, 'storage_id')->unlinking()->running();
    }

    /**
     * The work that makes the storage's volume.
     *
     * @return HasMany<StorageOperation, $this>
     */
    public function volumePreparations(): HasMany
    {
        return $this->hasMany(StorageOperation::class, 'storage_id')->prepareVolume();
    }

    /**
     * The work that makes the repository in the storage's volume.
     *
     * @return HasMany<StorageOperation, $this>
     */
    public function repositoryPreparations(): HasMany
    {
        return $this->hasMany(StorageOperation::class, 'storage_id')->prepareRepository();
    }

    /**
     * The work that brings the storage its first files: making its repository or filling it, also when it ended.
     *
     * @return HasMany<StorageOperation, $this>
     */
    public function makingOperations(): HasMany
    {
        return $this->hasMany(StorageOperation::class, 'storage_id')->makingFiles();
    }

    /**
     * The checkouts made from the storage that are still being prepared.
     *
     * @return HasMany<ProjectCheckout, $this>
     */
    public function preparingCheckouts(): HasMany
    {
        return $this->hasMany(ProjectCheckout::class, 'source_id')
            ->withStatus(ProjectCheckoutStatus::Preparing)
            ->notShared();
    }

    /**
     * The work that fills the storage from outside, also when it ended.
     *
     * @return HasMany<StorageOperation, $this>
     */
    public function fills(): HasMany
    {
        return $this->hasMany(StorageOperation::class, 'storage_id')->filling();
    }

    /**
     * The work still going on that fills the storage from outside.
     *
     * @return HasMany<StorageOperation, $this>
     */
    public function runningFills(): HasMany
    {
        return $this->hasMany(StorageOperation::class, 'storage_id')->filling()->running();
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the storage's first files are still on their way.
     */
    public function isBeingMade(): bool
    {
        return $this->unfinishedMaking()
            ->filter(static fn (StorageOperation $work): bool => $work->isRunning())
            ->isDefined();
    }

    /**
     * Whether it is a volume that holds its files.
     */
    public function isReadyVolume(): bool
    {
        return $this->type->is(StorageType::Volume) && $this->status->is(ProjectStorageStatus::Ready);
    }

    /**
     * Whether the volume is made and waits for its files.
     */
    public function isWaitingForFiles(): bool
    {
        return $this->status->is(ProjectStorageStatus::WaitingForFiles);
    }

    /**
     * Whether the folder can be unlinked: a folder, not a volume, whose unlink has not started.
     */
    public function isUnlinkable(): bool
    {
        return $this->type->is(StorageType::Folder) && $this->status->isNot(ProjectStorageStatus::Unlinking);
    }

    /**
     * Whether the copy or volume can be deleted: a ready volume that is not the project's current files and whose
     * repository no worktree shares, never a connected folder.
     */
    public function isDeletable(): bool
    {
        return $this->type->is(StorageType::Volume)
            && $this->status->is(ProjectStorageStatus::Ready)
            && $this->purpose->isNot(StoragePurpose::Repository)
            && ! $this->hasActiveWorktrees();
    }

    /**
     * Whether the files were found ready and are still those of the generation.
     */
    public function isReadyAs(string $generation): bool
    {
        return $this->status->is(ProjectStorageStatus::Ready) && $this->generation === $generation;
    }

    /**
     * Whether the project can switch to this storage: a ready volume its files were moved or restored into.
     */
    public function isSwitchable(): bool
    {
        return $this->purpose->isOneOf(StoragePurpose::Move, StoragePurpose::Restore, StoragePurpose::Previous)
            && $this->status->is(ProjectStorageStatus::Ready);
    }

    /**
     * Whether the volume is the one this storage was made for, by its name and its labels.
     */
    public function isHeldBy(VolumeInspection $volume): bool
    {
        return self::matchesVolume($this, $volume);
    }

    /**
     * Whether the volume's name and labels match the recorded storage and generation.
     */
    public static function matchesVolume(self|ProjectStorageResource $storage, VolumeInspection $volume): bool
    {
        $labels = [
            VolumeLabel::Storage->value => $storage->id,
            VolumeLabel::Generation->value => $storage->generation,
        ];

        return $volume->name === $storage->location && $volume->hasLabels($labels);
    }

    /**
     * Whether the folder still waits for the agents' Docker to be given it.
     */
    public function awaitsAccess(): bool
    {
        return $this->status->is(ProjectStorageStatus::WaitingForAccess);
    }

    // ----------[ Getters ]----------

    /**
     * The newest work that was to bring the storage its first files, while it goes on or once it failed.
     *
     * @return Option<StorageOperation>
     */
    public function unfinishedMaking(): Option
    {
        return $this->makingOperations()->latest('id')->option()
            ->filter(static fn (StorageOperation $work): bool => $work->isRunning() || $work->hasFailed());
    }

    /**
     * How it stands, in words, with when it was last checked once it is ready.
     */
    public function stateLine(): string
    {
        $label = $this->status->label();

        $checked = $this->checked_at
            ->filter(fn (): bool => $this->status->is(ProjectStorageStatus::Ready))
            ->map(static fn (string $checkedAt): string => __('projects.page.places.checked', [
                'state' => $label,
                'time' => CarbonImmutable::parse($checkedAt)->ago(),
            ]));

        return $checked->getOrElse($label);
    }

    /**
     * The name of the storage's volume in the agents' Docker.
     */
    public function volumeName(Installation $installation): string
    {
        return $this->reservation($installation)->name();
    }

    /**
     * What the files are, in words: a connected folder by its path, and a volume by how it came to be.
     */
    public function label(): string
    {
        if ($this->type->is(StorageType::Folder)) {
            return $this->location;
        }

        return match ($this->purpose) {
            StoragePurpose::SeparateCopy => $this->copyLabel(),
            StoragePurpose::Worktree => __('projects.storage.label.worktree'),
            StoragePurpose::Restore => __('projects.storage.label.restored', ['time' => $this->age()]),
            StoragePurpose::Move => __('projects.storage.label.moved', ['time' => $this->age()]),
            StoragePurpose::Previous => __('projects.storage.label.earlier', ['time' => $this->age()]),
            default => __('projects.storage.label.current'),
        };
    }

    /**
     * The reservation of the volume this storage holds files in.
     */
    public function reservation(Installation $installation): VolumeReservation
    {
        return $installation->reservationOf($this->id, $this->generation, $this->purpose);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProjectStorageResource
    {
        return ProjectStorageResource::from($this);
    }

    /**
     * The columns a new storage gets an id of its own for: its id, and the generation of its files.
     *
     * @return list<string>
     */
    #[Override]
    public function uniqueIds(): array
    {
        return ['id', 'generation'];
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses to switch the project to files that are not ready, that it uses already or that are an agent's own copy.
     */
    public function assertSwitchable(): void
    {
        if (! $this->isSwitchable()) {
            throw ProjectRefused::storageNotSwitchable();
        }
    }

    /**
     * Refuses to delete a connected folder, or a volume whose files are not ready.
     */
    public function assertDeletable(): void
    {
        StorageFormat::assertKnown($this->format);

        if (! $this->isDeletable()) {
            throw ProjectRefused::storageNotDeletable();
        }
    }

    /**
     * Refuses to forget a folder that was given already.
     */
    public function assertAwaitsAccess(): void
    {
        if (! $this->awaitsAccess()) {
            throw ProjectRefused::accessGiven();
        }
    }

    /**
     * Refuses a folder that has not gone missing, changed or been refused.
     */
    public function assertReconnectable(): void
    {
        if (! $this->status->isReconnectable()) {
            throw ProjectRefused::notReconnectable();
        }
    }

    /**
     * Refuses a lock while another actor has a turn near the storage, and a new one while a backup of it is made.
     */
    public function assertLockableBy(Actor $actor): void
    {
        $isHeldAlready = $this->hasLocksOf($actor->actorId());

        if (! $isHeldAlready && $this->isBackupRunning()) {
            throw ProjectRefused::backupRunning();
        }

        $this->assertNotHeldByOthers($actor->actorId());
    }

    /**
     * Refuses while any agent writes in the storage, in a folder around it or in one inside it, naming one that does.
     */
    public function assertNotHeld(): void
    {
        foreach (StorageLock::queryUnder(Project::query())->heldNear($this)->option() as $lock) {
            throw ProjectRefused::folderLockedBy($lock->holder_name);
        }
    }

    /**
     * Refuses while another actor has a turn in the storage, in a folder around it or in one inside it, naming one that
     * does. A command that goes on after the turn of its actor refuses nobody.
     */
    public function assertNotHeldByOthers(string $actorId): void
    {
        $locks = StorageLock::queryUnder(Project::query())->heldNear($this)->heldByOthersThan($actorId)->inTurn();

        foreach ($locks->option() as $lock) {
            throw ProjectRefused::folderLockedBy($lock->holder_name);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Whether a backup of the storage is made.
     */
    private function isBackupRunning(): bool
    {
        return $this->allRunningOperations()->contains(static fn (StorageOperation $work): bool => $work->isBackup());
    }

    /**
     * Whether the newest work that made its repository failed.
     */
    private function hasFailedPreparation(): bool
    {
        return $this->repositoryPreparations()->latest('id')->option()
            ->filter(static fn (StorageOperation $work): bool => $work->hasFailed())
            ->isDefined();
    }

    /**
     * Whether a report about the storage comes too late to count.
     */
    private function isIgnored(bool $isOfAnotherGeneration): bool
    {
        return $this->status->is(ProjectStorageStatus::Unlinking) || $isOfAnotherGeneration;
    }

    /**
     * Whether the inspection found other files in the folder than the ones it held before.
     */
    private function isReplaced(StorageInspectionData $data): bool
    {
        foreach ($data->identity as $found) {
            return $this->identity->reject($found)->isDefined();
        }

        return false;
    }

    /**
     * The label of an agent's own copy, with its branch when it has one.
     */
    private function copyLabel(): string
    {
        return $this->activeCheckouts()->onBranch()->option()
            ->flatMap(static fn (ProjectCheckout $checkout): Option => $checkout->branch)
            ->map(self::copyLabelOn(...))
            ->getOrCall(static fn (): string => __('projects.storage.label.copy'));
    }

    /**
     * The label of an agent's own copy that is on the branch.
     */
    private static function copyLabelOn(string $branch): string
    {
        return __('projects.storage.label.copy_on_branch', ['branch' => $branch]);
    }

    /**
     * How long ago the files came here, in words.
     */
    private function age(): string
    {
        return (string) $this->created_at?->ago();
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the volumes that wait for a check although making them failed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function uncheckedAfterFailure(Builder $query): void
    {
        $query->volume()->where('status', ProjectStorageStatus::NotChecked)
            ->whereHas('repositoryPreparations', static fn (Builder $work) => $work->where('status', StorageOperationStatus::Failed))
            ->whereDoesntHave('runningOperations');
    }

    /**
     * Limits the records to those whose type is folder.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function folder(Builder $query): void
    {
        $query->where('type', StorageType::Folder);
    }

    /**
     * Limits the records to those whose type is volume.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function volume(Builder $query): void
    {
        $query->where('type', StorageType::Volume);
    }

    /**
     * Limits the records to those whose status is ready.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ready(Builder $query): void
    {
        $query->where('status', ProjectStorageStatus::Ready);
    }

    /**
     * Limits the records to the one whose files are ready and still those of the generation.
     *
     * @param  Builder<self>  $query
     * @param  string  $generation
     */
    #[Scope]
    protected function readyAs(Builder $query, string $generation): void
    {
        $query->ready()->where('generation', $generation);
    }

    /**
     * Limits the records to those whose purpose is repository.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function repository(Builder $query): void
    {
        $query->where('purpose', StoragePurpose::Repository);
    }

    /**
     * Limits the records to those whose status is waiting for access.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waitingForAccess(Builder $query): void
    {
        $query->where('status', ProjectStorageStatus::WaitingForAccess);
    }

    /**
     * Limits the records to those with the location.
     *
     * @param  Builder<self>  $query
     * @param  string  $location
     */
    #[Scope]
    protected function withLocation(Builder $query, string $location): void
    {
        $query->where('location', $location);
    }

    /**
     * Limits the records to the folders the path lies in, the outermost first.
     *
     * @param  Builder<self>  $query
     * @param  string  $location
     */
    #[Scope]
    protected function around(Builder $query, string $location): void
    {
        $query->folder()->whereIn('location', FolderPath::foldersAround($location))->orderByRaw('length(location)');
    }
}
