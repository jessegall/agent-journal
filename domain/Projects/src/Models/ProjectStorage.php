<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Docker\Dto\VolumeReservation;
use App\Engine\Docker\Enums\VolumeLabel;
use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Projects\StorageFormat;
use Domain\Projects\Data\MoveProjectStorageData;
use Domain\Projects\Data\NameProjectVolumeData;
use Domain\Projects\Data\ReconnectProjectStorageData;
use Domain\Projects\Data\StorageInspectionData;
use Domain\Projects\Dto\CreateProjectStorageData;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Enums\ProjectStorageStatus;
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
use Domain\Projects\Events\ProjectStorageReconnected;
use Domain\Projects\Events\ProjectStorageRemoved;
use Domain\Projects\Events\ProjectStorageSwitched;
use Domain\Projects\Events\ProjectStorageUnlinked;
use Domain\Projects\Events\ProjectStorageUpdated;
use Domain\Projects\Events\ProjectStorageVolumeFillAwaited;
use Domain\Projects\Events\ProjectStorageVolumeNamed;
use Domain\Projects\Events\ProjectStorageVolumeRecorded;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Concerns\Api\ProjectStorageRelationApi;
use Domain\Projects\Resources\ProjectStorageResource;
use Domain\Projects\Utils\FolderPath;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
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
 * @property-read Project $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> around(string $location)
 * @method static \App\Engine\Domains\ModelQuery<static> folder()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> ready()
 * @method static \App\Engine\Domains\ModelQuery<static> readyAs(string $generation)
 * @method static \App\Engine\Domains\ModelQuery<static> repository()
 * @method static \App\Engine\Domains\ModelQuery<static> volume()
 * @method static \App\Engine\Domains\ModelQuery<static> waitingForAccess()
 * @method static \App\Engine\Domains\ModelQuery<static> withLocation(string $location)
 *
 * @mixin \Eloquent
 */
#[Table('project_storage')]
final class ProjectStorage extends ChildModel
{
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
     * Made only by its project, for files that lie there already. Raises the event for it.
     */
    public static function create(Project $project, CreateProjectStorageData $data): self
    {
        $storage = self::startedFor($project);

        $storage->fillFromData($data);

        $storage->save();

        $storage->raise(new ProjectStorageUpdated($project->id, $project->number));

        return $storage;
    }

    /**
     * Made only by its project, for files that go into a new volume of the purpose, named for this storage alone from
     * the start. Raises the event for it.
     */
    public static function createVolume(Project $project, Installation $installation, NameProjectVolumeData $data): self
    {
        $storage = self::startedFor($project);

        $storage->fillFromData($data);

        $storage->type = StorageType::Volume;
        $storage->id = $storage->newUniqueId();
        $storage->location = $storage->reservation($installation)->name();

        $storage->save();

        $storage->raise(new ProjectStorageVolumeNamed($project->id, $project->number));

        return $storage;
    }

    // ----------[ Mutations ]----------

    /**
     * Points to another place, as a new generation that was not checked yet.
     */
    public function moveTo(Project $project, MoveProjectStorageData $data): void
    {
        $this->fillFromData($data);

        $this->startGeneration();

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

        $this->status = $this->isReplaced($data) ? ProjectStorageStatus::Changed : $data->status;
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

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Project, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // ----------[ Predicates ]----------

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
            && ! $this->root->hasActiveWorktreesOf($this->id);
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
        return $volume->name === $this->location && $volume->hasLabels([
            VolumeLabel::Storage->value => $this->id,
            VolumeLabel::Generation->value => $this->generation,
        ]);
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

    // ----------[ Internals ]----------

    /**
     * A storage of the project in its first generation, not saved yet.
     */
    private static function startedFor(Project $project): self
    {
        $storage = new self();

        $storage->setProject($project);

        $storage->startGeneration();

        return $storage;
    }

    /**
     * Gives the storage a new generation, as its files are others than before.
     */
    private function startGeneration(): void
    {
        $this->generation = Str::lower((string) Str::ulid());
    }

    /**
     * Whether it is ignored.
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
        foreach ($this->root->getActiveCheckoutsOn($this->id) as $checkout) {
            foreach ($checkout->branch as $branch) {
                return __('projects.storage.label.copy_on_branch', ['branch' => $branch]);
            }
        }

        return __('projects.storage.label.copy');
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
