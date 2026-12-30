<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models;

use App\Engine\Data\DataCollection;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\FoundByAny;
use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use App\Engine\Sessions\Dto\CreateDriverRunFileChangeData;
use App\Engine\Sessions\Enums\GitMoveType;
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
 * @property ClearableOption<string> $moved_from
 * @property FileChangeType $type
 * @property int $added
 * @property int $removed
 * @property DataCollection<int, FileChangeEntryData> $entries
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $native_key
 * @property ClearableOption<string> $call_path_key
 * @property ClearableOption<GitMoveType> $git_move_type
 * @property ClearableOption<string> $git_move_call
 * @property-read DriverRun $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> byAgentItself()
 * @method static \App\Engine\Domains\ModelQuery<static> byNative(string $key)
 * @method static \App\Engine\Domains\ModelQuery<static> createdUnderName(string $name, \App\Engine\Options\Option<string> $since)
 * @method static \App\Engine\Domains\ModelQuery<static> forRuns(\App\Engine\Domains\ModelQuery<DriverRun> $runs)
 * @method static \App\Engine\Domains\ModelQuery<static> madeSince(\Carbon\CarbonInterface $since)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> oldestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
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
            'call_path_key' => ClearableOption::class,
            'git_move_call' => ClearableOption::class,
            'git_move_type' => ClearableOption::asCast(GitMoveType::class),
            'moved_from' => ClearableOption::class,
            'native_key' => ClearableOption::class,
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
        return self::record($run, $data)->get();
    }

    /**
     * Records a file change and fills in its lines if an earlier shell report only named the file.
     *
     * @param  DriverRun  $run
     * @param  CreateDriverRunFileChangeData  $data
     * @param  Option<string>  $callPathKey
     * @return Option<self>
     */
    public static function record(
        DriverRun $run,
        CreateDriverRunFileChangeData $data,
        Option $callPathKey = new None(),
    ): Option {
        $fileChange = new self();

        $fileChange->setDriverRun($run);

        $fileChange->fillFromData($data);

        $fileChange->entries = DataCollection::of(FileChangeEntryData::class, $data->entries);

        if ($callPathKey->isEmpty()) {
            $fileChange->save();

            return new Some($fileChange);
        }

        $fileChange->call_path_key = $callPathKey;

        $fileChange->setUniqueIds();

        $fileChange->updateTimestamps();

        $attributes = $fileChange->getAttributes();

        if ($fileChange->newQuery()->insertOrIgnore($attributes) === 0) {
            $marked = $fileChange->noteGitMove($run, $callPathKey->get());

            return $fileChange->addMissingLines($run, $callPathKey->get())->orElse($marked);
        }

        $fileChange->exists = true;
        $fileChange->wasRecentlyCreated = true;

        $fileChange->syncOriginal();

        return new Some($fileChange);
    }

    /**
     * Fills an earlier report that contained no line details, keeping its identity.
     *
     * @param  DriverRun  $run
     * @param  string  $callPathKey
     * @return Option<self>
     */
    private function addMissingLines(DriverRun $run, string $callPathKey): Option
    {
        if ($this->added === 0 && $this->removed === 0) {
            return new None();
        }

        $change = $run->fileChanges()->where('call_path_key', $callPathKey);
        $details = collect($this->getAttributes())->only(['added', 'removed', 'entries'])->all();
        $updated = (clone $change)->where('added', 0)->where('removed', 0)->whereJsonLength('entries', 0)->update($details);

        if ($updated === 1) {
            return $change->option();
        }

        return new None();
    }

    /**
     * Notes the Git command on an earlier report of the same change that came without it, and gives that change.
     *
     * @param  DriverRun  $run
     * @param  string  $callPathKey
     * @return Option<self>
     */
    private function noteGitMove(DriverRun $run, string $callPathKey): Option
    {
        if ($this->git_move_type->isEmpty()) {
            return new None();
        }

        $change = $run->fileChanges()->where('call_path_key', $callPathKey);
        $mark = collect($this->getAttributes())->only(['git_move_type', 'git_move_call'])->all();

        if ((clone $change)->whereNull('git_move_type')->update($mark) === 0) {
            return new None();
        }

        return $change->option();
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
     * Keeps the changes of the runs.
     *
     * @param  Builder<self>  $query
     * @param  ModelQuery<DriverRun>  $runs
     */
    #[Scope]
    protected function forRuns(Builder $query, ModelQuery $runs): void
    {
        FoundByAny::keepWithin($query, 'driver_run_id', $runs->select('driver_runs.id')->toBase());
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
        $query->whereNull('native_key');
    }

    /**
     * Limits the changes to those the native child made.
     *
     * @param  Builder<self>  $query
     * @param  string  $key
     */
    #[Scope]
    protected function byNative(Builder $query, string $key): void
    {
        $query->where('native_key', $key);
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
