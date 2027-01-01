<?php

declare(strict_types=1);

namespace Domain\Artifacts\Models;

use App\Engine\Actors\Concerns\ActsAsActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use Domain\Artifacts\Resources\ArtifactResource;
use Domain\Artifacts\Resources\ArtifactVisitorResource;
use Domain\Artifacts\Support\VisitorCache;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A visitor of a public link whose words were sent to an agent, as an actor of its own in the chat they went to.
 *
 * @property string $id
 * @property string $artifact_id
 * @property string $inbox_id
 * @property string $actor_id
 * @property string $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read \App\Engine\Actors\Models\Actor $actor
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forArtifact(string $artifactId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> writingIn(string $inboxId, string $name)
 *
 * @mixin \Eloquent
 */
#[Table('artifact_visitors')]
final class ArtifactVisitor extends RootModel implements Actor
{
    use ActsAsActor;

    // ----------[ Constructors ]----------

    /**
     * Makes the visitor of the artifact who writes in the chat under the name.
     *
     * @param  ArtifactResource  $artifact
     * @param  string  $inboxId
     * @param  string  $name
     * @return self
     */
    public static function create(ArtifactResource $artifact, string $inboxId, string $name): self
    {
        $visitor = new self();

        $visitor->artifact_id = $artifact->id;
        $visitor->inbox_id = $inboxId;
        $visitor->name = $name;

        $visitor->save();

        $visitor->getConnection()->afterCommit(app(VisitorCache::class)->forget(...));

        return $visitor;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ArtifactVisitorResource
    {
        return ArtifactVisitorResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the visitors to those of the artifact.
     *
     * @param  Builder<self>  $query
     * @param  string  $artifactId
     */
    #[Scope]
    protected function forArtifact(Builder $query, string $artifactId): void
    {
        $query->where('artifact_id', $artifactId);
    }

    /**
     * Limits the visitors to those who are one of the actors.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function forActorIds(Builder $query, array $actorIds): void
    {
        $query->whereIn('actor_id', $actorIds);
    }

    /**
     * Limits the visitors to the one of the chat with the name.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     * @param  string  $name
     */
    #[Scope]
    protected function writingIn(Builder $query, string $inboxId, string $name): void
    {
        $query->where('inbox_id', $inboxId)->where('name', $name);
    }
}
