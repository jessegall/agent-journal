<?php

declare(strict_types=1);

namespace Domain\Artifacts\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sharing\Enums\LinkDoor;
use App\Engine\Sharing\SharedLinkUse;
use Domain\Artifacts\Dto\LinkIssue;
use Domain\Artifacts\Enums\LinkEndReason;
use Domain\Artifacts\Enums\LinkLifetime;
use Domain\Artifacts\Events\ArtifactVisitorCommentsChanged;
use Domain\Artifacts\Events\ArtifactVisitorPlayChanged;
use Domain\Artifacts\Events\ArtifactVisitorsCommented;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Resources\ArtifactLinkResource;
use Domain\Artifacts\Support\ReleaseIntegrity;
use Illuminate\Container\Container;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Override;

/**
 * The one link of an artifact, which stays when it ends. Every change is one conditional write, so of two people who
 * change it at once only one does.
 *
 * @property string $artifact_id
 * @property ClearableOption<string> $release_id
 * @property ClearableOption<string> $secret_digest
 * @property int $generation
 * @property string $issuer_actor_id
 * @property string $operation_id
 * @property Carbon $issued_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $ended_at
 * @property ClearableOption<LinkEndReason> $end_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $never_ends
 * @property ClearableOption<string> $password_digest
 * @property ClearableOption<string> $secret_reference
 * @property bool $comments_open
 * @property bool $plays
 *
 * @method static \App\Engine\Domains\ModelQuery<static> awayFrom(string $origin)
 * @method static \App\Engine\Domains\ModelQuery<static> endedWithSecret()
 * @method static \App\Engine\Domains\ModelQuery<static> expired()
 * @method static \App\Engine\Domains\ModelQuery<static> issuedBy(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> open()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> showingUnsafe(int $oldestSafe)
 * @method static \App\Engine\Domains\ModelQuery<static> throughDoor(\App\Engine\Sharing\Enums\LinkDoor $door)
 *
 * @mixin \Eloquent
 */
#[Table('artifact_links')]
final class ArtifactLink extends RootModel
{
    /**
     * The most links the journal has open at once.
     */
    public const int LINK_LIMIT = 100;

    protected $primaryKey = 'artifact_id';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'release_id' => ClearableOption::class,
            'secret_digest' => ClearableOption::class,
            'secret_reference' => ClearableOption::class,
            'password_digest' => ClearableOption::class,
            'generation' => 'integer',
            'issued_at' => 'datetime',
            'expires_at' => 'datetime',
            'never_ends' => 'boolean',
            'comments_open' => 'boolean',
            'plays' => 'boolean',
            'ended_at' => 'datetime',
            'end_reason' => ClearableOption::asCast(LinkEndReason::class),
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Who the sealed secret of the link of that generation is opened for.
     */
    public static function secretOwner(string $artifactId, int $generation): string
    {
        return "artifact-link:{$artifactId}:{$generation}";
    }

    /**
     * Gives the artifact the link to the copy, in place of the one of the generation the person saw.
     *
     * @param  Artifact  $artifact
     * @param  Actor  $issuer
     * @param  LinkIssue  $issue
     * @param  ArtifactRelease  $release
     * @param  string  $rules  the writer as it is now
     * @param  Option<string>  $reference  where the secret is sealed
     * @return void
     *
     * @throws LinkRefused
     */
    public static function issue(
        Artifact $artifact,
        Actor $issuer,
        LinkIssue $issue,
        ArtifactRelease $release,
        string $rules,
        Option $reference = new None(),
    ): void {
        self::assertPreviewed($issuer, $issue, $release);
        self::assertIntact($release);
        self::assertRoomFor($artifact->id);
        self::assertSecretUnused($issue);
        self::assertLeased($release, $rules);
        self::assertWritten(self::write($artifact, $issuer, $issue, $reference));
    }

    // ----------[ Mutations ]----------

    /**
     * Lets visitors of the link play its copy; only a link that is there does.
     */
    public function startPlaying(Artifact $artifact): void
    {
        if ($this->secret_digest->isEmpty() || $this->plays) {
            return;
        }

        $this->plays = true;

        $this->save();

        $this->raise(new ArtifactVisitorPlayChanged($artifact->id, $artifact->actor_id));
    }

    /**
     * Has visitors of the link see only the pictures again.
     */
    public function stopPlaying(Artifact $artifact): void
    {
        if (! $this->plays) {
            return;
        }

        $this->plays = false;

        $this->save();

        $this->raise(new ArtifactVisitorPlayChanged($artifact->id, $artifact->actor_id));
    }

    /**
     * Has the link take comments of visitors; only a link that is there does.
     */
    public function openComments(Artifact $artifact): void
    {
        if ($this->secret_digest->isEmpty()) {
            return;
        }

        $this->comments_open = true;

        $this->save();

        $this->raise(new ArtifactVisitorCommentsChanged($artifact->id, $artifact->actor_id, false));
    }

    /**
     * Has the link take no more comments of visitors.
     */
    public function closeComments(Artifact $artifact): void
    {
        if ($this->secret_digest->isEmpty()) {
            return;
        }

        $this->comments_open = false;

        $this->save();

        $this->raise(new ArtifactVisitorCommentsChanged($artifact->id, $artifact->actor_id, false));
    }

    /**
     * Says that visitors commented, so the person who made the link can be told.
     */
    public function noticeVisitors(Artifact $artifact): void
    {
        $this->raise(new ArtifactVisitorsCommented($artifact->id, $this->issuer_actor_id));
    }

    /**
     * Writes the link only while it is at the generation the person saw; false when it is at another one.
     *
     * @param  Artifact  $artifact
     * @param  Actor  $issuer
     * @param  LinkIssue  $issue
     * @param  Option<string>  $reference  where the secret is sealed
     * @return bool
     */
    private static function write(
        Artifact $artifact,
        Actor $issuer,
        LinkIssue $issue,
        Option $reference = new None(),
    ): bool {
        $values = [
            'release_id' => $issue->releaseId,
            'secret_digest' => $issue->secretDigest,
            'secret_reference' => $reference->getOrElse(null),
            'password_digest' => $issue->passwordDigest->getOrElse(null),
            'comments_open' => false,
            'plays' => $issue->plays,
            'generation' => $issue->generation + 1,
            'issuer_actor_id' => $issuer->actorId(),
            'operation_id' => $issue->operationId,
            'issued_at' => DB::raw('now()'),
            ...self::endOf($issue->lifetime),
            'ended_at' => null,
            'end_reason' => null,
        ];

        if ($issue->generation === 0) {
            $inserted = self::query()->insertOrIgnore([
                ...$values,
                'artifact_id' => $artifact->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $inserted === 1;
        }

        return self::query()->where('artifact_id', $artifact->id)->where('generation', $issue->generation)
            ->update($values) === 1;
    }

    /**
     * The columns that say when a link made now ends, for one that never does too.
     *
     * @param  LinkLifetime  $lifetime
     * @return array<string, bool|Expression|null>
     */
    private static function endOf(LinkLifetime $lifetime): array
    {
        $isForGood = $lifetime === LinkLifetime::Never;
        $end = $isForGood ? null : DB::raw("now() + interval '{$lifetime->value} days'");

        return [
            'never_ends' => $isForGood,
            'expires_at' => $end,
        ];
    }

    /**
     * Ends the link of the artifact, only while it is at the generation; false when it is at another one or has none.
     */
    public static function end(string $artifactId, int $generation, LinkEndReason $reason): bool
    {
        return self::query()->where('artifact_id', $artifactId)->where('generation', $generation)->open()
            ->update(self::endedValues($reason)) === 1;
    }

    /**
     * Ends each of the links that still opens, and gives the frozen copies they showed.
     *
     * @param  list<string>  $artifactIds
     * @param  LinkEndReason  $reason
     * @return list<string>
     */
    public static function endAll(array $artifactIds, LinkEndReason $reason): array
    {
        $releaseIds = self::query()->whereKey($artifactIds)->open()->whereNotNull('release_id')->toBase()
            ->pluck('release_id');

        self::query()->whereKey($artifactIds)->open()->update(self::endedValues($reason));

        return $releaseIds->values()->all();
    }

    /**
     * Lets go of where the secret was sealed, once it is erased.
     */
    public function forgetSecret(): void
    {
        $this->secret_reference->clear();

        $this->save();
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses another link than the journal keeps, for an artifact that has none open.
     */
    public static function assertRoomFor(string $artifactId): void
    {
        $isNew = ! self::query()->whereKey($artifactId)->open()->exists();
        $shared = Container::getInstance()->make(SharedLinkUse::class)->openShared();

        if ($isNew && self::query()->open()->count() + $shared >= self::LINK_LIMIT) {
            throw LinkRefused::tooMany();
        }
    }

    /**
     * Refuses Play for a copy the person who makes the link has not seen play.
     */
    private static function assertPreviewed(Actor $issuer, LinkIssue $issue, ArtifactRelease $release): void
    {
        if ($issue->plays && ! $release->isPreviewedBy($issuer)) {
            throw LinkRefused::reviewAgain();
        }
    }

    /**
     * Refuses a copy that no longer holds what was reviewed.
     */
    private static function assertIntact(ArtifactRelease $release): void
    {
        if (! Container::getInstance()->make(ReleaseIntegrity::class)->isIntact($release)) {
            throw LinkRefused::reviewAgain();
        }
    }

    /**
     * Refuses a secret some link already has.
     */
    private static function assertSecretUnused(LinkIssue $issue): void
    {
        $isShared = Container::getInstance()->make(SharedLinkUse::class)->sharedHoldsKey($issue->secretDigest);

        if ($isShared || self::query()->where('secret_digest', $issue->secretDigest)->exists()) {
            throw LinkRefused::reviewAgain();
        }
    }

    /**
     * Refuses a copy whose address links are no longer open at, and holds the lease until the change is committed.
     */
    private static function assertLeased(ArtifactRelease $release, string $rules): void
    {
        if (! ArtifactLinkLease::holdFor($release->origin, $release->door, $rules)) {
            throw LinkRefused::noAddress();
        }
    }

    /**
     * Refuses a link somebody changed meanwhile.
     */
    private static function assertWritten(bool $isWritten): void
    {
        if (! $isWritten) {
            throw LinkRefused::changed();
        }
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ArtifactLinkResource
    {
        return ArtifactLinkResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the links to those that show a copy made before the oldest one that is safe.
     *
     * @param  Builder<self>  $query
     * @param  int  $oldestSafe
     */
    #[Scope]
    protected function showingUnsafe(Builder $query, int $oldestSafe): void
    {
        $query->whereIn('release_id', ArtifactRelease::query()->unsafe($oldestSafe)->select('id'));
    }

    /**
     * Limits the links to those that were not ended, expired ones among them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNotNull('secret_digest');
    }

    /**
     * Limits the links to those whose time is over, by the time of the database.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function expired(Builder $query): void
    {
        $query->whereRaw('expires_at <= now()');
    }

    /**
     * Limits the links to those shown through the door.
     *
     * @param  Builder<self>  $query
     * @param  LinkDoor  $door
     */
    #[Scope]
    protected function throughDoor(Builder $query, LinkDoor $door): void
    {
        $query->whereIn('release_id', static fn (Query\Builder $releases): Query\Builder => $releases
            ->from('artifact_releases')->select('id')->where('door', $door->value));
    }

    /**
     * Limits the links to those shown at another address than this one.
     *
     * @param  Builder<self>  $query
     * @param  string  $origin
     */
    #[Scope]
    protected function awayFrom(Builder $query, string $origin): void
    {
        $query->whereIn('release_id', static fn (Query\Builder $releases): Query\Builder => $releases
            ->from('artifact_releases')->select('id')->where('origin', '!=', $origin));
    }

    /**
     * Limits the links to those that were ended and whose secret is still sealed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function endedWithSecret(Builder $query): void
    {
        $query->whereNotNull('secret_reference')->whereNotNull('ended_at');
    }

    /**
     * Limits the links to those the actor issued.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function issuedBy(Builder $query, string $actorId): void
    {
        $query->where('issuer_actor_id', $actorId);
    }

    /**
     * The values an ended link has, one generation on.
     *
     * @param  LinkEndReason  $reason
     * @return array<string, mixed>
     */
    private static function endedValues(LinkEndReason $reason): array
    {
        return [
            'release_id' => null,
            'secret_digest' => null,
            'password_digest' => null,
            'comments_open' => false,
            'generation' => DB::raw('generation + 1'),
            'ended_at' => DB::raw('now()'),
            'end_reason' => $reason->value,
        ];
    }
}
