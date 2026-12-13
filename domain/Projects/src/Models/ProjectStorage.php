<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Casts\OptionCast;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dtos\VolumeInspection;
use App\Engine\Docker\Dtos\VolumeReservation;
use App\Engine\Docker\Enums\VolumeLabel;
use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Domains\ChildModel;
use Domain\Projects\Data\StorageInspectionData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Events\ProjectStorageUnlinked;
use Domain\Projects\Events\ProjectStorageUpdated;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Resources\ProjectStorageResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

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
 * @property Option<int> $free_bytes
 * @property Option<int> $total_bytes
 * @property Option<string> $checked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Option<VolumeInspectionData> $volume
 * @property string $note
 * @property Option<string> $identity
 * @property VolumePurpose $purpose
 * @property-read Project $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('project_storage')]
final class ProjectStorage extends ChildModel
{
    /**
     * {@inheritDoc}
     */
    protected $attributes = [
        'purpose' => 'repository',
    ];

    /**
     * @column volume \PhpOption\Option<\App\Engine\Docker\Data\VolumeInspectionData>
     *
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'type' => StorageType::class,
            'purpose' => VolumePurpose::class,
            'status' => ProjectStorageStatus::class,
            'free_bytes' => OptionCast::class,
            'total_bytes' => OptionCast::class,
            'checked_at' => OptionCast::class,
            'identity' => OptionCast::class,
            'volume' => OptionCast::class.':'.VolumeInspectionData::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its project, for files that lie there already.
     */
    public static function create(Project $project, StorageType $type, string $location): self
    {
        $storage = new self();

        $storage->project_id = $project->id;
        $storage->type = $type;
        $storage->location = $location;
        $storage->generation = Str::lower((string) Str::ulid());
        $storage->status = ProjectStorageStatus::NotChecked;
        $storage->free_bytes = None::create();
        $storage->total_bytes = None::create();
        $storage->checked_at = None::create();
        $storage->volume = None::create();
        $storage->identity = None::create();

        $storage->save();

        return $storage;
    }

    // ----------[ Mutations ]----------

    /**
     * Names the volume this storage will hold its files in, for this storage alone.
     */
    public function nameVolume(Project $project, string $installationId, VolumePurpose $purpose): void
    {
        $this->purpose = $purpose;
        $this->location = $this->reservation($installationId)->name();

        $this->save();

        $this->raise(new ProjectStorageUpdated($project->id, $project->number));
    }

    /**
     * Points to another place, as a new generation that was not checked yet.
     */
    public function moveTo(Project $project, string $location): void
    {
        $this->location = $location;
        $this->generation = Str::lower((string) Str::ulid());
        $this->status = ProjectStorageStatus::NotChecked;
        $this->free_bytes = None::create();
        $this->total_bytes = None::create();
        $this->checked_at = None::create();

        $this->save();

        $this->raise(new ProjectStorageUpdated($project->id, $project->number));
    }

    /**
     * Takes the folder at that path in place of the one that went missing or changed, not yet inspected. Raises the event for
     * it.
     */
    public function reconnect(Project $project, string $folder): void
    {
        $this->assertReconnectable();

        $this->location = $folder;
        $this->status = ProjectStorageStatus::NotChecked;
        $this->identity = None::create();
        $this->note = '';
        $this->free_bytes = None::create();
        $this->total_bytes = None::create();
        $this->checked_at = None::create();

        $this->save();

        $this->raise(new ProjectStorageUpdated($project->id, $project->number));
    }

    /**
     * Whether the folder can be unlinked: a folder, not a volume, whose unlink has not started.
     */
    public function isUnlinkable(): bool
    {
        return $this->type === StorageType::Folder && $this->status !== ProjectStorageStatus::Unlinking;
    }

    /**
     * Writes down that no new work uses the copy or volume while it is deleted.
     */
    public function startDeletion(Project $project): void
    {
        $this->changeStatus($project, ProjectStorageStatus::Deleting);
    }

    /**
     * Takes the copy or volume back into use after its delete was refused.
     */
    public function cancelDeletion(Project $project): void
    {
        $this->changeStatus($project, ProjectStorageStatus::Ready);
    }

    /**
     * Whether the copy or volume can be deleted: a volume in use as it is, never a connected folder.
     */
    public function isDeletable(): bool
    {
        return $this->type === StorageType::Volume && $this->status === ProjectStorageStatus::Ready;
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
        $this->changeStatus($project, ProjectStorageStatus::WaitingForAccess);
    }

    /**
     * Keeps what an inspection found.
     */
    public function recordInspection(Project $project, StorageInspectionData $data): void
    {
        if ($this->status === ProjectStorageStatus::Unlinking) {
            return;
        }

        $isReplaced = $data->identity !== '' && $this->identity->filter(static fn (string $known): bool => $known !== $data->identity)->isDefined();

        $this->status = $isReplaced ? ProjectStorageStatus::Changed : $data->status;
        $this->free_bytes = $data->freeBytes;
        $this->total_bytes = $data->totalBytes;
        $this->note = $isReplaced ? __('projects.folder_check.replaced') : $data->note;
        $this->identity = $this->identity->orElse(Option::fromValue($data->identity)->filter(static fn (string $given): bool => $given !== ''));
        $this->checked_at = new Some(now()->toIso8601String());

        $this->save();

        $this->raise(new ProjectStorageUpdated($project->id, $project->number));
    }

    /**
     * Keeps the facts of the volume the journal made for this storage, which is ready from then on.
     */
    public function recordVolume(Project $project, VolumeInspectionData $volume): void
    {
        $this->volume = new Some($volume);

        $this->changeStatus($project, ProjectStorageStatus::Ready);
    }

    /**
     * Keeps the facts of its volume while it waits for its files from outside.
     */
    public function recordVolumeWaitingForFiles(Project $project, VolumeInspectionData $volume): void
    {
        $this->volume = new Some($volume);
        $this->status = ProjectStorageStatus::WaitingForFiles;

        $this->save();

        $this->raise(new ProjectStorageUpdated($project->id, $project->number));
    }

    /**
     * Points the storage at the volume its folder was copied into; the folder stays where it is.
     */
    public function becomeVolume(Project $project): void
    {
        $this->type = StorageType::Volume;
        $this->purpose = VolumePurpose::Repository;
        $this->location = $this->volume->map(static fn (VolumeInspectionData $volume): string => $volume->name)->getOrElse($this->location);

        $this->save();

        $this->raise(new ProjectStorageUpdated($project->id, $project->number));
    }

    /**
     * Makes the storage ready once the work that filled it from outside ended well.
     */
    public function markFilled(Project $project): void
    {
        $this->changeStatus($project, ProjectStorageStatus::Ready);
    }

    // ----------[ Predicates ]----------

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
        return $this->status === ProjectStorageStatus::WaitingForAccess;
    }

    // ----------[ Getters ]----------

    /**
     * The reservation of the volume this storage holds files in.
     */
    public function reservation(string $installationId): VolumeReservation
    {
        return VolumeReservation::of($installationId, $this->id, $this->generation, $this->purpose);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProjectStorageResource
    {
        return ProjectStorageResource::from($this);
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

    // ----------[ Asserts ]----------

    /**
     * Refuses to delete a connected folder, or a volume whose files are not ready.
     */
    public function assertDeletable(): void
    {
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
     * Sets the storage's status and raises the event for it.
     */
    private function changeStatus(Project $project, ProjectStorageStatus $status): void
    {
        $this->status = $status;

        $this->save();

        $this->raise(new ProjectStorageUpdated($project->id, $project->number));
    }
}
