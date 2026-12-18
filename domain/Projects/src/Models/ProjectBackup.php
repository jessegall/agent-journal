<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use Domain\Projects\Data\TestedRestoreData;
use Domain\Projects\Data\WrittenBackupData;
use Domain\Projects\Enums\BackupDisk;
use Domain\Projects\Events\ProjectBackupConfirmed;
use Domain\Projects\Events\ProjectBackupCreated;
use Domain\Projects\Events\ProjectBackupRestored;
use Domain\Projects\Events\ProjectBackupTested;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Concerns\Api\ProjectBackupRelationApi;
use Domain\Projects\Resources\ProjectBackupResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One backup of a project's files: of which storage and generation, where it lies once it was written, its digest, the
 * reference of the sealed key that opens it, whether a restore was tested and whether it lies on another disk.
 *
 * @property string $id
 * @property string $project_id
 * @property string $storage_id
 * @property string $operation_id
 * @property string $generation
 * @property-read ClearableOption<string> $location
 * @property-write string|Option<string> $location
 * @property-read ClearableOption<string> $digest
 * @property-write string|Option<string> $digest
 * @property-read ClearableOption<string> $key_reference
 * @property-write string|Option<string> $key_reference
 * @property BackupDisk $disk
 * @property bool $is_restore_tested
 * @property-read ClearableOption<string> $restore_fault
 * @property-write string|Option<string> $restore_fault
 * @property-read ClearableOption<string> $restore_operation_id
 * @property-write string|Option<string> $restore_operation_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Project $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forOperation(string $operationId)
 * @method static \App\Engine\Domains\ModelQuery<static> forRestoreOperation(string $restoreOperationId)
 * @method static \App\Engine\Domains\ModelQuery<static> forStorage(string $storageId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> restoreTested()
 * @method static \App\Engine\Domains\ModelQuery<static> withLocation()
 *
 * @mixin \Eloquent
 */
#[Table('project_backups')]
final class ProjectBackup extends ChildModel
{
    use ProjectBackupRelationApi;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'disk' => BackupDisk::Unknown,
        'is_restore_tested' => false,
    ];

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'location' => ClearableOption::class,
            'digest' => ClearableOption::class,
            'key_reference' => ClearableOption::class,
            'disk' => BackupDisk::class,
            'is_restore_tested' => 'boolean',
            'restore_fault' => ClearableOption::class,
            'restore_operation_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The backup of the storage that the operation writes, made only by its project.
     */
    public static function create(Project $project, ProjectStorage $storage, StorageOperation $operation): self
    {
        $backup = new self();

        $backup->setProject($project);

        $backup->storage_id = $storage->id;
        $backup->operation_id = $operation->id;
        $backup->generation = $storage->generation;

        $backup->save();

        $backup->raise(new ProjectBackupCreated($project->id, $project->number, $backup->id));

        return $backup;
    }

    // ----------[ Mutations ]----------

    /**
     * Takes where the written backup lies, its digest, the reference of its key and its disk.
     */
    public function markWritten(Project $project, WrittenBackupData $data): void
    {
        $this->fillFromData($data);
        $this->save();

        $this->raise(new ProjectBackupConfirmed($project->id, $project->number, $this->id));
    }

    /**
     * Takes how the test restore went.
     */
    public function markTested(Project $project, TestedRestoreData $data): void
    {
        $this->fillFromData($data);

        $this->save();

        $this->raise(new ProjectBackupTested($project->id, $project->number, $this->id));
    }

    /**
     * Takes the work that restores the backup beside the current files; the same work again changes nothing.
     */
    public function restoreWith(Project $project, StorageOperation $operation): void
    {
        $this->restore_operation_id = $operation->id;

        $this->save();

        $this->raise(new ProjectBackupRestored($project->id, $project->number, $this->id));
    }

    // ----------[ Relations ]----------

    /**
     * The project of the project backup.
     *
     * @return BelongsTo<Project, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProjectBackupResource
    {
        return ProjectBackupResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a backup that was never written whole, or that did not come back whole when it was tested.
     */
    public function assertRestorable(): void
    {
        if (! $this->isWritten()) {
            throw ProjectRefused::backupUnsaved();
        }

        if ($this->restore_fault->isDefined()) {
            throw ProjectRefused::backupDamaged();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Whether it is written.
     */
    private function isWritten(): bool
    {
        return $this->location->isDefined() && $this->key_reference->isDefined();
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the records to those of the operation.
     *
     * @param  Builder<self>  $query
     * @param  string  $operationId
     */
    #[Scope]
    protected function forOperation(Builder $query, string $operationId): void
    {
        $query->where('operation_id', $operationId);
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
     * Limits the records to those marked restore tested.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function restoreTested(Builder $query): void
    {
        $query->where('is_restore_tested', true);
    }

    /**
     * Limits the records to those of the restore operation.
     *
     * @param  Builder<self>  $query
     * @param  string  $restoreOperationId
     */
    #[Scope]
    protected function forRestoreOperation(Builder $query, string $restoreOperationId): void
    {
        $query->where('restore_operation_id', $restoreOperationId);
    }

    /**
     * Limits the records to those with a location.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withLocation(Builder $query): void
    {
        $query->whereNotNull('location');
    }
}
