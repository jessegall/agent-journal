<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models;

use App\Engine\Data\DataCollection;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use App\Engine\Sessions\Dto\CreateDriverRunFileChangeData;
use App\Engine\Sessions\Models\Concerns\Api\DriverRunFileChangeRelationApi;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use Carbon\CarbonInterface;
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
 * @property \App\Engine\Options\ClearableOption<string> $moved_from
 * @property FileChangeType $type
 * @property int $added
 * @property int $removed
 * @property \App\Engine\Data\DataCollection<int, \App\Engine\Drivers\Data\FileChangeEntryData> $entries
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property \App\Engine\Options\ClearableOption<string> $native_subagent_key
 * @property-read \App\Engine\Sessions\Models\DriverRun $root
 * @method static \App\Engine\Domains\ModelQuery<static> byAgentItself()
 * @method static \App\Engine\Domains\ModelQuery<static> bySubagent(string $key)
 * @method static \App\Engine\Domains\ModelQuery<static> createdUnderName(string $name, \App\Engine\Options\Option<string> $since)
 * @method static \App\Engine\Domains\ModelQuery<static> madeSince(\Carbon\CarbonInterface $since)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> oldestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @mixin \Eloquent
 */
#[KeepsNewest(self::KEPT)]
#[Table('driver_run_file_changes')]
final class DriverRunFileChange extends ChildModel implements Prunable
{
    use DriverRunFileChangeRelationApi;

    /**
     * The key of the setting that holds how many file edits of agents are kept.
     */
    public const string KEPT = 'engine.file_changes_kept';

    /**
     * How many are kept unless a user says otherwise.
     */
    public const int KEPT_DEFAULT = 1000;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'moved_from' => ClearableOption::class,
            'native_subagent_key' => ClearableOption::class,
            'type' => FileChangeType::class,
            'entries' => DataCollection::asCast(FileChangeEntryData::class),
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its run, from one change its file watcher reported.
     */
    public static function create(DriverRun $run, CreateDriverRunFileChangeData $data): self
    {
        $fileChange = new self();

        $fileChange->setDriverRun($run);

        $fileChange->fillFromData($data);

        $fileChange->entries = DataCollection::of(FileChangeEntryData::class, $data->entries);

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
     * Every change, also of a run that goes on.
     *
     * @return ModelQuery<self>
     */
    #[Override]
    public function prunable(): ModelQuery
    {
        return self::queryUnder(DriverRun::query())->newestFirst();
    }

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
     * Limits the changes to those that made a file with the name, in any folder.
     *
     * @param  Builder<self>  $query
     * @param  string  $name
     * @param  Option<string>  $since
     */
    #[Scope]
    protected function createdUnderName(Builder $query, string $name, Option $since = new None()): void
    {
        $escapedName = addcslashes($name, '\\%_');
        $suffix = "%/{$escapedName}";

        $query->where('type', FileChangeType::Create)->where(
            static fn (Builder $paths): Builder => $paths->where('path', $name)->orWhereLike('path', $suffix),
        );

        foreach ($since as $start) {
            $query->where('created_at', '>=', $start);
        }
    }

    /**
     * Limits the changes to those made at the time or later.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $since
     */
    #[Scope]
    protected function madeSince(Builder $query, CarbonInterface $since): void
    {
        $query->where('created_at', '>=', $since);
    }

    /**
     * Limits the changes to those no native child is known to have made.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function byAgentItself(Builder $query): void
    {
        $query->whereNull('native_subagent_key');
    }

    /**
     * Limits the changes to those the native child made.
     *
     * @param  Builder<self>  $query
     * @param  string  $key
     */
    #[Scope]
    protected function bySubagent(Builder $query, string $key): void
    {
        $query->where('native_subagent_key', $key);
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
