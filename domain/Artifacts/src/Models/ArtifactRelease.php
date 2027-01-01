<?php

declare(strict_types=1);

namespace Domain\Artifacts\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sharing\Dto\LinkAddress;
use App\Engine\Sharing\Enums\LinkDoor;
use Domain\Artifacts\Data\ReleaseManifestData;
use Domain\Artifacts\Dto\LinkIssue;
use Domain\Artifacts\Dto\PreviewKey;
use Domain\Artifacts\Dto\ReleasePlay;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Enums\ReleaseFault;
use Domain\Artifacts\Enums\ReleaseState;
use Domain\Artifacts\Events\ArtifactLinkEnded;
use Domain\Artifacts\Events\ArtifactReviewChanged;
use Domain\Artifacts\Events\ArtifactShared;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Resources\ArtifactReleaseResource;
use Domain\Artifacts\Support\ReleaseLabel;
use Domain\Artifacts\Support\ReleaseRules;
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
 * @property ClearableOption<string> $pending_artifact_id
 * @property ClearableOption<ReleaseFault> $fault
 * @property bool $holds_system
 * @property string|null $private_rules
 * @property int $safe_copy_number
 * @property int|null $play_length
 * @property ClearableOption<string> $play_digest
 * @property int $safe_play_number
 * @property ClearableOption<string> $preview_digest
 * @property Carbon|null $preview_ends_at
 * @property Carbon|null $previewed_at
 * @property ClearableOption<string> $previewer_actor_id
 *
 * @method static \App\Engine\Domains\ModelQuery<static> abandoned()
 * @method static \App\Engine\Domains\ModelQuery<static> forArtifact(string $artifactId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> pending()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> reviewOpen()
 * @method static \App\Engine\Domains\ModelQuery<static> unsafe(int $oldestSafe)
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
     * The most bytes the frozen copies of the whole journal take.
     */
    public const int ROOM_LIMIT = 1024 * 1024 * 1024;

    /**
     * The most bytes one copy takes, which it reserves while it is made.
     */
    public const int BYTE_LIMIT = 64 * 1024 * 1024;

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
            'pending_artifact_id' => ClearableOption::class,
            'fault' => ClearableOption::asCast(ReleaseFault::class),
            'holds_system' => 'boolean',
            'play_digest' => ClearableOption::class,
            'preview_digest' => ClearableOption::class,
            'preview_ends_at' => 'datetime',
            'previewed_at' => 'datetime',
            'previewer_actor_id' => ClearableOption::class,
        ];
    }

    private const int PREVIEW_MINUTES = 10;

    // ----------[ Constructors ]----------

    /**
     * A copy of the version for the reviewer, to be opened at the address.
     *
     * @param  Artifact  $artifact
     * @param  Actor  $reviewer
     * @param  int  $version
     * @param  LinkAddress  $address
     * @param  string  $rules  the writers as they are now
     * @param  string  $privateRules  the private writer as it is now
     * @return self
     */
    public static function create(
        Artifact $artifact,
        Actor $reviewer,
        int $version,
        LinkAddress $address,
        string $rules,
        string $privateRules,
    ): self {
        ArtifactLink::assertRoomFor($artifact->id);
        self::assertNoneOpen($artifact);
        self::assertRoom();

        $release = new self();

        $release->artifact_id = $artifact->id;
        $release->version = $version;
        $release->origin = $address->origin;
        $release->door = $address->door;
        $release->type = $artifact->type;
        $release->writer_rules = $rules;
        $release->private_rules = $privateRules;
        $release->safe_copy_number = ReleaseRules::OLDEST_SAFE_COPY;
        $release->safe_play_number = ReleaseRules::OLDEST_SAFE_PLAY;

        $release->pending_artifact_id = $artifact->id;
        $release->bytes = self::BYTE_LIMIT;
        $release->title = ReleaseLabel::orElse($artifact->title, __('artifacts.release.title'));
        $release->reviewer_actor_id = $reviewer->actorId();
        $release->review_deadline = now()->addMinutes(self::REVIEW_MINUTES);

        $release->holds_system = $artifact->versionNumbered($version)
            ->flatMap(static fn (ArtifactVersion $drawn): Option => $drawn->systemTie())
            ->isDefined();

        $release->save();

        $release->announce($artifact);

        return $release;
    }

    // ----------[ Getters ]----------

    /**
     * The review that is open for the artifact, or else the person's last that made no copy while it lasts.
     *
     * @param  Artifact  $artifact
     * @param  Actor  $reviewer
     * @return Option<self>
     */
    public static function currentFor(Artifact $artifact, Actor $reviewer): Option
    {
        $open = self::query()->forArtifact($artifact->id)->reviewOpen()->pending()->option();

        if ($open->isDefined()) {
            return $open;
        }

        return self::query()->forArtifact($artifact->id)->reviewOpen()
            ->where('state', ReleaseState::Failed)->where('reviewer_actor_id', $reviewer->actorId())
            ->orderByDesc('id')->option();
    }

    /**
     * The copy of the artifact that is still being made.
     *
     * @param  string  $artifactId
     * @return Option<self>
     */
    public static function preparingOf(string $artifactId): Option
    {
        return self::query()->forArtifact($artifactId)->pending()->where('state', ReleaseState::Preparing)->option();
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps what was made of the copy, so it can be approved.
     *
     * @param  Artifact  $artifact
     * @param  ReleaseManifestData  $manifest
     * @param  int  $bytes
     * @param  Option<ReleasePlay>  $play
     */
    public function finish(
        Artifact $artifact,
        ReleaseManifestData $manifest,
        int $bytes,
        Option $play = new None(),
    ): void {
        $this->fillFromData($manifest);

        foreach ($play as $file) {
            $this->play_length = $file->length;
            $this->play_digest = $file->digest;
        }

        $this->state = ReleaseState::Ready;
        $this->bytes = $bytes;

        $this->save();

        $this->announce($artifact);
    }

    /**
     * Notes why no copy was made; the artifact is free for another review.
     */
    public function fail(Artifact $artifact, ReleaseFault $fault): void
    {
        $this->state = ReleaseState::Failed;
        $this->fault = $fault;
        $this->bytes = 0;

        $this->pending_artifact_id->clear();

        $this->save();

        $this->announce($artifact);
    }

    /**
     * Lets a preview key of a person open the copy for ten minutes; what somebody else saw of it is forgotten.
     */
    public function startPreview(Actor $previewer, PreviewKey $key): void
    {
        if (! $this->previewer_actor_id->isSameAs(new Some($previewer->actorId()))) {
            $this->previewed_at = null;
        }

        $this->previewer_actor_id = $previewer->actorId();

        $this->preview_digest = $key->digest;

        $this->preview_ends_at = Carbon::now()->addMinutes(self::PREVIEW_MINUTES);

        $this->save();
    }

    /**
     * Notes that a link of the sharer shows the copy, so it is no review any more.
     */
    public function approve(Artifact $artifact, Actor $sharer): void
    {
        $this->pending_artifact_id->clear();

        $this->save();

        $this->raise(new ArtifactShared(
            $artifact->id,
            $artifact->title,
            $artifact->actor_id,
            $artifact->user_id,
            $sharer->actorId(),
        ));
    }

    /**
     * Deletes the copy whose link ended, which the page of the artifact shows at once.
     *
     * @param  Artifact  $artifact
     */
    public function end(Artifact $artifact): void
    {
        $this->delete();

        $this->raise(new ArtifactLinkEnded($artifact->id, $artifact->number, $artifact->actor_id));
    }

    /**
     * Says that the review of the artifact changed.
     */
    private function announce(Artifact $artifact): void
    {
        $this->raise(new ArtifactReviewChanged($artifact->id, $artifact->number, $artifact->actor_id));
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a second review of the artifact while one is open.
     */
    private static function assertNoneOpen(Artifact $artifact): void
    {
        if (self::query()->forArtifact($artifact->id)->pending()->exists()) {
            throw LinkRefused::reviewOpen();
        }
    }

    /**
     * Refuses a copy the journal has no room left for.
     */
    private static function assertRoom(): void
    {
        if ((int) self::query()->sum('bytes') + self::BYTE_LIMIT > self::ROOM_LIMIT) {
            throw LinkRefused::noRoom();
        }
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the review still waits for its files.
     */
    public function isPreparing(): bool
    {
        return $this->state->is(ReleaseState::Preparing);
    }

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
            && $this->isManifest($issue->manifestHash)
            && ! ArtifactLink::query()->where('release_id', $this->id)->exists();
    }

    /**
     * The playing file of the copy; none when it cannot be played.
     *
     * @return Option<ReleasePlay>
     */
    public function play(): Option
    {
        return $this->play_digest->map(
            fn (string $digest): ReleasePlay => new ReleasePlay((int) $this->play_length, $digest),
        );
    }

    /**
     * Whether the person saw the copy play.
     */
    public function isPreviewedBy(Actor $person): bool
    {
        return $this->previewed_at !== null && $this->previewer_actor_id->isSameAs(new Some($person->actorId()));
    }

    /**
     * Whether the person can see the copy play: its maker, and anybody once a link shows it.
     */
    public function isPreviewableBy(Actor $person): bool
    {
        return $this->state->is(ReleaseState::Ready)
            && $this->play()->isDefined()
            && ($this->reviewer_actor_id === $person->actorId()
                || ArtifactLink::query()->where('release_id', $this->id)->exists());
    }

    /**
     * Whether the hash is the one of what the copy holds.
     */
    public function isManifest(string $hash): bool
    {
        return $this->manifest_hash->filter(hash_equals(?, $hash))->isDefined();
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
     * Limits the copies to the reviews that are open.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereNotNull('pending_artifact_id');
    }

    /**
     * Limits the copies to those made before the oldest one that is safe.
     *
     * @param  Builder<self>  $query
     * @param  int  $oldestSafe
     */
    #[Scope]
    protected function unsafe(Builder $query, int $oldestSafe): void
    {
        $query->where('safe_copy_number', '<', $oldestSafe);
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
