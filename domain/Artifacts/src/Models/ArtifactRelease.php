<?php

declare(strict_types=1);

namespace Domain\Artifacts\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use Domain\Artifacts\Dto\LinkAddress;
use Domain\Artifacts\Dto\LinkIssue;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Enums\LinkDoor;
use Domain\Artifacts\Enums\ReleaseState;
use Domain\Artifacts\Resources\ArtifactReleaseResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query;
use Illuminate\Support\Carbon;
use Override;

/**
 * A frozen copy of one version of an artifact, as a person reviews it and a link shows it.
 *
 * @property string $id
 * @property string $artifact_id
 * @property int $version
 * @property string $reviewer_actor_id
 * @property string $origin
 * @property LinkDoor $door
 * @property string $title
 * @property ArtifactType $type
 * @property string $writer_rules
 * @property ReleaseState $state
 * @property Carbon $review_deadline
 * @property ClearableOption<string> $manifest_hash
 * @property int $bytes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> abandoned()
 * @method static \App\Engine\Domains\ModelQuery<static> forArtifact(string $artifactId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> reviewOpen()
 * @method static \App\Engine\Domains\ModelQuery<static> unshown()
 *
 * @mixin \Eloquent
 */
#[Table('artifact_releases')]
final class ArtifactRelease extends RootModel
{
    /**
     * How long, in minutes, a review can be approved.
     */
    public const int REVIEW_MINUTES = 30;

    /**
     * {@inheritDoc}
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'state' => ReleaseState::Preparing,
        'bytes' => 0,
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'door' => LinkDoor::class,
            'type' => ArtifactType::class,
            'state' => ReleaseState::class,
            'review_deadline' => 'datetime',
            'manifest_hash' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A copy of the version for the reviewer, to be opened at the address.
     *
     * @param  Artifact  $artifact
     * @param  Actor  $reviewer
     * @param  int  $version
     * @param  LinkAddress  $address
     * @param  string  $rules  the writer as it is now
     * @return self
     */
    public static function create(
        Artifact $artifact,
        Actor $reviewer,
        int $version,
        LinkAddress $address,
        string $rules,
    ): self {
        $release = new self();

        $release->artifact_id = $artifact->id;
        $release->version = $version;
        $release->origin = $address->origin;
        $release->door = $address->door;
        $release->title = $artifact->title;
        $release->type = $artifact->type;
        $release->writer_rules = $rules;
        $release->reviewer_actor_id = $reviewer->actorId();
        $release->review_deadline = now()->addMinutes(self::REVIEW_MINUTES);

        $release->save();

        return $release;
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the person can approve this very copy for a link, made by the writer as it is now.
     *
     * @param  Actor  $person
     * @param  LinkIssue  $issue
     * @param  string  $rules  the writer as it is now
     * @return bool
     */
    public function isApprovableBy(Actor $person, LinkIssue $issue, string $rules): bool
    {
        return $this->reviewer_actor_id === $person->actorId()
            && $this->state->is(ReleaseState::Ready)
            && $this->writer_rules === $rules
            && $this->manifest_hash->filter(static fn (string $hash): bool => hash_equals(
                $hash,
                $issue->manifestHash,
            ))->isDefined()
            && ! ArtifactLink::query()->where('release_id', $this->id)->exists();
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ArtifactReleaseResource
    {
        return ArtifactReleaseResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the copies to those of the artifact.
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
     * Limits the copies to those whose review is still open, by the time of the database.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function reviewOpen(Builder $query): void
    {
        $query->whereRaw('review_deadline > now()');
    }

    /**
     * Limits the copies to those no link shows.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unshown(Builder $query): void
    {
        $query->whereNotExists(static fn (Query\Builder $links): Query\Builder => $links
            ->from('artifact_links')
            ->whereColumn('artifact_links.release_id', 'artifact_releases.id'));
    }

    /**
     * Limits the copies to those no link shows and whose review is over.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function abandoned(Builder $query): void
    {
        $query->scopes(['unshown' => []])->whereRaw('review_deadline <= now()');
    }
}
