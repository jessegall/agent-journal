<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use Domain\Projects\Data\LeftoverBackupData;
use Domain\Projects\Data\LeftoverVolumeData;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Events\ProjectLeftoverCleaned;
use Domain\Projects\Events\ProjectLeftoverCreated;
use Domain\Projects\Models\Concerns\Api\ProjectLeftoverRelationApi;
use Domain\Projects\Resources\ProjectLeftoverResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;
use Spatie\LaravelData\DataCollection;

/**
 * What is left of a deleted project: the name and id it had, who deleted it, the facts of its backups, and the volumes and
 * folder access still to clean up. It outlives the project and its records.
 *
 * @property string $id
 * @property string $project_id
 * @property string $project_name
 * @property int $project_number
 * @property string $actor_id
 * @property DataCollection<int, LeftoverBackupData> $backups
 * @property DataCollection<int, LeftoverVolumeData> $volumes
 * @property list<string> $folder_grants
 * @property bool $is_cleaned
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Project $project
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> ofActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> ofActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> uncleaned()
 * @method static \App\Engine\Domains\ModelQuery<static> withBackups()
 *
 * @mixin \Eloquent
 */
#[Table('project_leftovers')]
final class ProjectLeftover extends RootModel
{
    use BelongsToOneActor;
    use MatchesWords;
    use ProjectLeftoverRelationApi;

    /**
     * The words column.
     */
    protected const string WORDS_COLUMN = 'project_name';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_cleaned' => false,
    ];

    /**
     * @column folder_grants list<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'backups' => DataCollection::class.':'.LeftoverBackupData::class,
            'volumes' => DataCollection::class.':'.LeftoverVolumeData::class,
            'folder_grants' => 'array',
            'is_cleaned' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * What is left of the project the actor deletes, whose volumes hold these contents, by the id of their storage.
     *
     * @param  Actor  $actor
     * @param  Project  $project
     * @param  array<string, StorageContentsData>  $contents
     * @return self
     */
    public static function create(Actor $actor, Project $project, array $contents): self
    {
        $deleted = new self();

        $deleted->fillFromData($project->leftovers($contents));

        $deleted->project_id = $project->id;
        $deleted->actor_id = $actor->getKey();

        $deleted->save();

        $deleted->raise(new ProjectLeftoverCreated($deleted->id, $project->id));

        return $deleted;
    }

    // ----------[ Mutations ]----------

    /**
     * Writes down that every volume and folder access of the deleted project is cleaned up.
     */
    public function markCleaned(): void
    {
        $this->is_cleaned = true;

        $this->save();

        $this->raise(new ProjectLeftoverCleaned($this->id, $this->project_id));
    }

    // ----------[ Getters ]----------

    /**
     * The backup a restore takes: the newest whose restore was tested, else the newest; none when none was kept.
     *
     * @return Option<LeftoverBackupData>
     */
    public function newestBackup(): Option
    {
        $backups = collect($this->backups->all())->sortByDesc(static fn (LeftoverBackupData $backup): array => [
            $backup->isRestoreTested,
            $backup->madeAt->getTimestamp(),
        ]);

        return Option::fromValue($backups->first());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProjectLeftoverResource
    {
        return ProjectLeftoverResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * The project of the project leftover.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the rows to deleted projects whose leftovers are not cleaned up yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function uncleaned(Builder $query): void
    {
        $query->where('is_cleaned', false);
    }

    /**
     * Limits the rows to deleted projects that kept at least one backup, the newest delete first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withBackups(Builder $query): void
    {
        $query->whereJsonLength('backups', '>', 0)->latest();
    }

    /**
     * Keeps the deleted projects whose name holds the words, or whose id they are.
     *
     * @param  Builder<self>  $query
     * @param  string  $words
     */
    #[Scope]
    protected function containingWords(Builder $query, string $words): void
    {
        $query->where(
            static fn (Builder $matching) => $matching->whereLike(
                'project_name',
                '%'.$words.'%',
            )->orWhere('project_id', $words),
        );
    }
}
