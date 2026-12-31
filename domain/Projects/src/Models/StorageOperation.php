<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use Domain\Projects\Data\BreakOffStorageOperationData;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Data\UpdateStorageOperationData;
use Domain\Projects\Dto\CreateStorageOperationData;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Events\StorageOperationAgreed;
use Domain\Projects\Events\StorageOperationBrokeOff;
use Domain\Projects\Events\StorageOperationCreated;
use Domain\Projects\Events\StorageOperationEnded;
use Domain\Projects\Events\StorageOperationSourceChosen;
use Domain\Projects\Events\StorageOperationUpdated;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\BackUpProjectStorage;
use Domain\Projects\Jobs\StorageJob;
use Domain\Projects\Models\Concerns\Api\StorageOperationRelationApi;
use Domain\Projects\Resources\StorageOperationResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * One piece of work on storage, written down before it does anything, so it can go on after a crash: what it does, for which
 * generation, how far it came and how it ended.
 *
 * @property string $id
 * @property string $project_id
 * @property string $storage_id
 * @property StorageOperationType $type
 * @property string $generation
 * @property int $progress
 * @property StorageOperationStatus $status
 * @property ClearableOption<string> $outcome
 * @property int $reserved_bytes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<StorageContentsData> $agreed_files
 * @property ClearableOption<string> $source_id
 * @property int $failed_tries
 * @property ClearableOption<string> $starter_actor_id
 * @property-read Collection<int, ProjectBackup> $backups
 * @property-read int|null $backups_count
 * @property-read Collection<int, ProjectCheckout> $checkouts
 * @property-read int|null $checkouts_count
 * @property-read Collection<int, ProjectBackup> $restoredBackups
 * @property-read int|null $restored_backups_count
 * @property-read Project $root
 * @property-read Collection<int, ProjectTransfer> $transfers
 * @property-read int|null $transfers_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> backup()
 * @method static \App\Engine\Domains\ModelQuery<static> filling()
 * @method static \App\Engine\Domains\ModelQuery<static> finishedMove()
 * @method static \App\Engine\Domains\ModelQuery<static> forStorage(string $storageId)
 * @method static \App\Engine\Domains\ModelQuery<static> makingFiles()
 * @method static \App\Engine\Domains\ModelQuery<static> makingVolume()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> notFailed()
 * @method static \App\Engine\Domains\ModelQuery<static> prepareRepository()
 * @method static \App\Engine\Domains\ModelQuery<static> prepareVolume()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> running()
 * @method static \App\Engine\Domains\ModelQuery<static> unlinking()
 *
 * @mixin \Eloquent
 */
#[Table('storage_operations')]
final class StorageOperation extends ChildModel
{
    use StorageOperationRelationApi;

    /**
     * The most tries that may break off on an unforeseen error before the work ends as failed.
     */
    public const int FAILED_TRY_LIMIT = 5;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'progress' => 0,
        'failed_tries' => 0,
        'outcome' => Option::NONE,
        'status' => StorageOperationStatus::Running,
    ];

    /**
     * @column agreed_files \App\Engine\Options\ClearableOption<\Domain\Projects\Data\StorageContentsData>
     *
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'type' => StorageOperationType::class,
            'status' => StorageOperationStatus::class,
            'agreed_files' => ClearableOption::asCast(StorageContentsData::class),
            'source_id' => ClearableOption::class,
            'starter_actor_id' => ClearableOption::class,
            'outcome' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its project, for one storage, with the room on its disk it keeps while it runs.
     */
    public static function create(Project $project, ProjectStorage $storage, CreateStorageOperationData $data): self
    {
        $operation = new self();

        $operation->setProject($project);

        $operation->fillFromData($data);

        $operation->storage_id = $storage->id;
        $operation->generation = $storage->generation;

        $operation->save();

        $operation->raise(new StorageOperationCreated($project->id, $project->number));

        return $operation;
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps the storage this work copies the project's files from.
     */
    public function copyFrom(Project $project, ProjectStorage $source): void
    {
        $this->source_id = $source->id;

        $this->save();

        $this->raise(new StorageOperationSourceChosen($project->id, $project->number));
    }

    /**
     * Keeps exactly what the owner agreed to lose with the storage this work deletes.
     */
    public function agreeTo(Project $project, StorageContentsData $contents): void
    {
        $this->agreed_files = $contents;

        $this->save();

        $this->raise(new StorageOperationAgreed($project->id, $project->number));
    }

    /**
     * Counts a try that broke off on an unforeseen error: the work is tried again, and ends as failed with the error once
     * the tries reach the limit.
     */
    public function breakOff(Project $project, BreakOffStorageOperationData $data): void
    {
        $this->assertRunning();

        $this->failed_tries++;

        if ($this->failed_tries >= self::FAILED_TRY_LIMIT) {
            $this->status = StorageOperationStatus::Failed;
            $this->outcome = __('projects.storage_job.gave_up', ['error' => $data->error]);

            $this->save();

            $this->raise(new StorageOperationEnded($project->id, $project->number));

            return;
        }

        $this->outcome = __('projects.storage_job.trying_again');

        $this->save();

        $this->raise(new StorageOperationBrokeOff($project->id, $project->number));
    }

    /**
     * Keeps how far the work came, or how it ended, and gives back whether this was new; the same end again changes nothing.
     */
    public function updateWith(Project $project, UpdateStorageOperationData $data): bool
    {
        if ($this->isSameEnd($data)) {
            return false;
        }

        $this->assertRunning();

        $this->fillFromData($data->state);

        // Also a try that changed nothing counts as one, so work that waits does not keep others from their turn.
        $this->touch();

        $event = $this->progressEvent($project);

        $this->raise($event);

        return true;
    }

    /**
     * Keeps what a step of the work gave where it belongs: on the storage, the backup or the checkout.
     */
    public function keepResult(Project $project, ProjectStorage $storage, StorageStepResultData $result): void
    {
        foreach ($result->volume as $volume) {
            $storage->keepVolume($project, $volume);
        }

        foreach ($result->writtenBackup as $written) {
            $this->firstBackup()->get()->markWritten($project, $written);
        }

        foreach ($result->testedRestore as $tested) {
            $this->firstBackup()->get()->markTested($project, $tested);
        }

        foreach ($result->preparedCheckout as $prepared) {
            foreach ($this->allCheckouts() as $checkout) {
                $checkout->confirm($project, $prepared);
            }
        }
    }

    /**
     * What follows once the work is done: the files are filled, gone or sent.
     */
    public function finish(Project $project, ProjectStorage $storage): void
    {
        match ($this->type) {
            StorageOperationType::Fill => $storage->markFilled($project),
            StorageOperationType::Unlink => $storage->deleteFor($project),
            StorageOperationType::Delete => $storage->finishDeletion($project),
            default => null,
        };

        foreach ($this->sentTransfers() as $transfer) {
            $transfer->complete($project);
        }
    }

    /**
     * What follows once the work failed: files that were to go stay, and the transfer, the checkout or the filling of a
     * volume that waited for it fails.
     */
    public function giveUp(Project $project, ProjectStorage $storage): void
    {
        match ($this->type) {
            StorageOperationType::Delete => $storage->cancelDeletion($project),
            StorageOperationType::PrepareVolume => $storage->failFills($project, $this->outcome),
            StorageOperationType::PrepareRepository => $storage->failPreparation($project),
            default => null,
        };

        foreach ($this->sentTransfers() as $transfer) {
            $transfer->fail($project);
        }

        foreach ($this->allCheckouts() as $checkout) {
            $checkout->fail($project);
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
     * The backup the work writes.
     *
     * @return HasMany<ProjectBackup, $this>
     */
    public function backups(): HasMany
    {
        return $this->hasMany(ProjectBackup::class, 'operation_id');
    }

    /**
     * The backup the work restores.
     *
     * @return HasMany<ProjectBackup, $this>
     */
    public function restoredBackups(): HasMany
    {
        return $this->hasMany(ProjectBackup::class, 'restore_operation_id');
    }

    /**
     * The transfer whose chosen files the work sends.
     *
     * @return HasMany<ProjectTransfer, $this>
     */
    public function transfers(): HasMany
    {
        return $this->hasMany(ProjectTransfer::class, 'operation_id');
    }

    /**
     * The checkouts the work prepares, leaving out the shares of them that native children hold.
     *
     * @return HasMany<ProjectCheckout, $this>
     */
    public function checkouts(): HasMany
    {
        return $this->hasMany(ProjectCheckout::class, 'operation_id')->notShared();
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the work still goes on.
     */
    public function isRunning(): bool
    {
        return $this->status->is(StorageOperationStatus::Running);
    }

    /**
     * Whether the work is about the storage as it is now, and not about files it held before.
     */
    public function isOfSameGeneration(ProjectStorage $storage): bool
    {
        return $storage->generation === $this->generation;
    }

    /**
     * Whether the work ended without doing what it was for.
     */
    public function hasFailed(): bool
    {
        return $this->status->is(StorageOperationStatus::Failed);
    }

    /**
     * Whether it ended and the storage's first files hung on it; a volume that could not be made fails its filling.
     */
    public function endsMakingFiles(): bool
    {
        if ($this->isRunning()) {
            return false;
        }

        return match ($this->type) {
            StorageOperationType::PrepareRepository, StorageOperationType::Fill => true,
            StorageOperationType::PrepareVolume => $this->hasFailed(),
            default => false,
        };
    }

    /**
     * Whether it was to make the project's repository and failed.
     */
    public function hasFailedRepository(): bool
    {
        return $this->type->is(StorageOperationType::PrepareRepository) && $this->hasFailed();
    }

    /**
     * Whether it made a volume, which files can come into from now on.
     */
    public function hasMadeVolume(): bool
    {
        return $this->type->is(StorageOperationType::PrepareVolume) && $this->status->is(StorageOperationStatus::Done);
    }

    /**
     * Whether the work makes a backup.
     */
    public function isBackup(): bool
    {
        return $this->type->is(StorageOperationType::Backup);
    }

    /**
     * Whether the files the work sends become the project's current ones, and do not go into a separate copy.
     */
    public function sendsCurrentFiles(): bool
    {
        return $this->sentTransfers()->contains(static fn (ProjectTransfer $sent): bool => ! $sent->is_separate_copy);
    }

    // ----------[ Getters ]----------

    /**
     * What the backup waits for, or whether it is being written or tested.
     */
    public function backupLine(): string
    {
        foreach ($this->outcome as $waitsFor) {
            return $waitsFor;
        }

        if ($this->progress >= BackUpProjectStorage::TESTING_PROGRESS) {
            return __('projects.reader.backup_testing');
        }

        return __('projects.reader.backup_writing');
    }

    /**
     * The job that does the work.
     */
    public function jobOf(Project $project): StorageJob
    {
        return $this->type->jobFor($project->id, $this->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): StorageOperationResource
    {
        return StorageOperationResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a change to work that ended already.
     */
    private function assertRunning(): void
    {
        if (! $this->isRunning()) {
            throw ProjectRefused::operationEnded();
        }
    }

    // ----------[ Internals ]----------

    /**
     * What is told of the work as it stands now: how far it came, or that it is over.
     */
    private function progressEvent(Project $project): StorageOperationUpdated
    {
        if ($this->isRunning()) {
            return new StorageOperationUpdated($project->id, $project->number);
        }

        return new StorageOperationEnded($project->id, $project->number);
    }

    /**
     * The transfers whose files the work sends; none for work of another type.
     *
     * @return Collection<int, ProjectTransfer>
     */
    private function sentTransfers(): Collection
    {
        if (! $this->type->isTransfer()) {
            return new Collection();
        }

        return $this->allTransfers();
    }

    /**
     * Whether the operation has already ended this way.
     */
    private function isSameEnd(UpdateStorageOperationData $data): bool
    {
        return $this->status->is($data->state->status) && ! $this->isRunning();
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the records to those whose status is running.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function running(Builder $query): void
    {
        $query->where('status', StorageOperationStatus::Running);
    }

    /**
     * Limits the records to those whose type is prepare volume.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function prepareVolume(Builder $query): void
    {
        $query->where('type', StorageOperationType::PrepareVolume);
    }

    /**
     * Limits the records to the work that makes a volume, with or without a repository in it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function makingVolume(Builder $query): void
    {
        $query->whereIn('type', [StorageOperationType::PrepareVolume, StorageOperationType::PrepareRepository]);
    }

    /**
     * Limits the records to those that bring a storage its first files.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function makingFiles(Builder $query): void
    {
        $query->whereIn('type', [StorageOperationType::PrepareRepository, StorageOperationType::Fill]);
    }

    /**
     * Limits the records to those whose type is prepare repository.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function prepareRepository(Builder $query): void
    {
        $query->where('type', StorageOperationType::PrepareRepository);
    }

    /**
     * Limits the records to those whose status is not failed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notFailed(Builder $query): void
    {
        $query->where('status', '!=', StorageOperationStatus::Failed);
    }

    /**
     * Limits the records to those whose type is backup.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function backup(Builder $query): void
    {
        $query->where('type', StorageOperationType::Backup);
    }

    /**
     * Limits the records to those of the storage.
     *
     * @param  Builder<self>  $query
     * @param  string  $storageId
     */
    #[Scope]
    protected function forStorage(Builder $query, string $storageId): void
    {
        $query->where('storage_id', $storageId);
    }

    /**
     * Limits the records to those whose type is unlink.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unlinking(Builder $query): void
    {
        $query->where('type', StorageOperationType::Unlink);
    }

    /**
     * Limits the records to those whose type is fill.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function filling(Builder $query): void
    {
        $query->where('type', StorageOperationType::Fill);
    }

    /**
     * Limits the records to work that copied or restored the files and finished.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function finishedMove(Builder $query): void
    {
        $query->where('status', StorageOperationStatus::Done)
            ->whereIn('type', [StorageOperationType::Copy, StorageOperationType::Restore]);
    }
}
