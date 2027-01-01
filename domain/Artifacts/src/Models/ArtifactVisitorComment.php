<?php

declare(strict_types=1);

namespace Domain\Artifacts\Models;

use App\Engine\Domains\RootModel;
use Domain\Artifacts\Events\ArtifactVisitorCommentsChanged;
use Domain\Artifacts\Resources\ArtifactVisitorCommentResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * What a visitor of the link of an artifact wrote. Only the viewer adds one, and it stays apart from the comments of
 * the journal.
 *
 * @property string $id
 * @property string $artifact_id
 * @property int $version
 * @property string $name
 * @property string $body
 * @property Carbon|null $noticed_at
 * @property Carbon|null $handled_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forArtifact(string $artifactId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> unnoticed()
 *
 * @mixin \Eloquent
 */
#[Table('artifact_visitor_comments')]
final class ArtifactVisitorComment extends RootModel
{
    /**
     * The most comments of visitors an artifact shows, the newest first.
     */
    public const int SHOWN_LIMIT = 200;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'noticed_at' => 'datetime',
            'handled_at' => 'datetime',
        ];
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps that a person passed it on, so it no longer counts as waiting.
     */
    public function handle(Artifact $artifact): void
    {
        $this->handled_at = now();

        $this->save();

        $this->raise(new ArtifactVisitorCommentsChanged($artifact->id, $artifact->actor_id));
    }

    /**
     * Deletes it for good.
     */
    public function remove(Artifact $artifact): void
    {
        $this->delete();

        $this->raise(new ArtifactVisitorCommentsChanged($artifact->id, $artifact->actor_id));
    }

    /**
     * Deletes it and every other comment on the artifact for good.
     */
    public function removeWithTheRest(Artifact $artifact): void
    {
        self::query()->forArtifact($artifact->id)->delete();

        $this->raise(new ArtifactVisitorCommentsChanged($artifact->id, $artifact->actor_id));
    }

    /**
     * Keeps that the person who shares was told of it and of every other comment on the artifact.
     */
    public function markNoticedWithTheRest(Artifact $artifact): void
    {
        self::query()->forArtifact($artifact->id)->whereNull('noticed_at')->update(['noticed_at' => now()]);

        $this->raise(new ArtifactVisitorCommentsChanged($artifact->id, $artifact->actor_id));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ArtifactVisitorCommentResource
    {
        return ArtifactVisitorCommentResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the comments to those on the artifact.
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
     * Limits the comments to those the person who shares was not told of, the oldest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unnoticed(Builder $query): void
    {
        $query->whereNull('noticed_at')->orderBy('created_at');
    }
}
