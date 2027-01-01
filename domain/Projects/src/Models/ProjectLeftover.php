<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\DataCollection;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use Domain\Projects\Data\LeftoverBackupData;
use Domain\Projects\Data\LeftoverVolumeData;
use Domain\Projects\Dto\CreateProjectLeftoverData;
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
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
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

    protected const string WORDS_COLUMN = 'project_name';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['is_cleaned' => false];

    /**
     * @column folder_grants list<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'backups' => DataCollection::asCast(LeftoverBackupData::class),
            'volumes' => DataCollection::asCast(LeftoverVolumeData::class),
            'folder_grants' => 'array',
            'is_cleaned' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * What is left of the project the actor deletes.
     *
     * @param  Actor  $actor
     * @param  Project  $project
     * @param  CreateProjectLeftoverData  $data
     * @return self
     */
    public static function create(Actor $actor, Project $project, CreateProjectLeftoverData $data): self
    {
        $deleted = new self();

        $deleted->setProject($project);
        $deleted->setActor($actor);

        $deleted->fillFromData($data);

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
