<?php

declare(strict_types=1);

namespace Domain\Artifacts\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\ModelQuery;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use Domain\Artifacts\Models\Concerns\Api\ArtifactVersionRelationApi;
use Domain\Artifacts\Resources\ArtifactVersionResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query;
use Illuminate\Support\Carbon;
use Override;

/**
 * One version of an artifact, which never changes: who made it and what changed.
 *
 * @property string $id
 * @property string $artifact_id
 * @property int $number
 * @property string $actor_id
 * @property string $change
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Artifact $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> numbered(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> superseded()
 *
 * @mixin \Eloquent
 */
#[KeepsNewest(self::KEPT)]
#[Table('artifact_versions')]
final class ArtifactVersion extends ChildModel implements Prunable
{
    use ArtifactVersionRelationApi;
    use BelongsToOneActor;

    /**
     * The setting that holds how many versions beside the newest of each artifact are kept.
     */
    public const string KEPT = 'artifacts.versions';

    // ----------[ Constructors ]----------

    /**
     * The version the artifact moved on to. Made only by a publish of its artifact.
     */
    public static function create(Artifact $artifact, Actor $actor, string $change): self
    {
        $version = new self();

        $version->setActor($actor);

        $version->artifact_id = $artifact->id;
        $version->number = $artifact->version;
        $version->change = $change;

        $version->save();

        return $version;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Artifact, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Artifact::class, 'artifact_id');
    }

    // ----------[ Getters ]----------

    /**
     * Every version but the newest of each artifact, the newest first.
     */
    #[Override]
    public function prunable(): ModelQuery
    {
        return self::queryUnder(Artifact::query())->scopes(['superseded' => []])->orderByDesc('id');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ArtifactVersionResource
    {
        return ArtifactVersionResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the versions to the one with the number.
     *
     * @param  Builder<self>  $query
     * @param  int  $number
     */
    #[Scope]
    protected function numbered(Builder $query, int $number): void
    {
        $query->where('number', $number);
    }

    /**
     * Leaves out the version each artifact stands at.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function superseded(Builder $query): void
    {
        $query->whereNotExists(static fn (Query\Builder $current): Query\Builder => $current
            ->from('artifacts')
            ->whereColumn('artifacts.id', 'artifact_versions.artifact_id')
            ->whereColumn('artifacts.version', 'artifact_versions.number'));
    }
}
