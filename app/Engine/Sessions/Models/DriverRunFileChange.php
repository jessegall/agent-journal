<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models;

use App\Engine\Data\DataCollection;
use App\Engine\Domains\ChildModel;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Options\ClearableOption;
use App\Engine\Sessions\Models\Concerns\Api\DriverRunFileChangeRelationApi;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A file a driver run changed in its working folder, as the run's file watcher reported it.
 *
 * @property string $id
 * @property string $driver_run_id
 * @property string $path
 * @property ClearableOption<string> $moved_from
 * @property FileChangeType $type
 * @property int $added
 * @property int $removed
 * @property DataCollection<int, FileChangeEntryData> $entries
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read DriverRun $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> oldestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('driver_run_file_changes')]
final class DriverRunFileChange extends ChildModel
{
    use DriverRunFileChangeRelationApi;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'moved_from' => ClearableOption::class,
            'type' => FileChangeType::class,
            'entries' => DataCollection::asCast(FileChangeEntryData::class),
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its run, from one change its file watcher reported.
     */
    public static function create(DriverRun $run, FileChangeData $change): self
    {
        $fileChange = new self();

        $fileChange->setDriverRun($run);
        $fileChange->path = $change->path;
        $fileChange->type = $change->type;
        $fileChange->added = $change->added;
        $fileChange->removed = $change->removed;
        $fileChange->moved_from = $change->movedFromPath();
        $fileChange->entries = DataCollection::of(FileChangeEntryData::class, $change->entries);

        $fileChange->save();

        return $fileChange;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<DriverRun, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(DriverRun::class, 'driver_run_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): DriverRunFileChangeResource
    {
        return DriverRunFileChangeResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Orders the changes in the order they were recorded.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestFirst(Builder $query): void
    {
        $query->orderBy('created_at')->orderBy('id');
    }

    /**
     * Orders the changes newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }
}
