<?php

declare(strict_types=1);

namespace Domain\Artifacts\Models;

use App\Engine\Attributes\RawData;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use Carbon\CarbonImmutable;
use Domain\Artifacts\Dto\GivenUpVersions;
use Domain\Artifacts\Dto\ScreenOutcome;
use Domain\Artifacts\Dto\ScreenPlan;
use Domain\Artifacts\Enums\ScreenFault;
use Domain\Artifacts\Enums\ScreenState;
use Domain\Artifacts\Resources\ArtifactScreenResource;
use Domain\Artifacts\Still\LeftOutNote;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query;
use Illuminate\Support\Carbon;
use Override;

/**
 * The still screen of a version: what it is made of, and the finished file of it or why there is none.
 *
 * @property string $id
 * @property string $version_id
 * @property string $name
 * @property string $title
 * @property int $width
 * @property int $height
 * @property int $position
 * @property string $source_digest
 * @property ClearableOption<string> $rules
 * @property ScreenState $state
 * @property ClearableOption<string> $file_digest
 * @property int|null $file_size
 * @property array<array-key, mixed>|null $left_out
 * @property ClearableOption<string> $reason
 * @property int|null $took_ms
 * @property ClearableOption<string> $claim_id
 * @property Carbon|null $claimed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int $times_given_back
 *
 * @method static \App\Engine\Domains\ModelQuery<static> claimedBy(string $claimId)
 * @method static \App\Engine\Domains\ModelQuery<static> forArtifact(string $artifactId)
 * @method static \App\Engine\Domains\ModelQuery<static> forFiles(list<string> $digests)
 * @method static \App\Engine\Domains\ModelQuery<static> forVersion(string $versionId)
 * @method static \App\Engine\Domains\ModelQuery<static> madeFrom(list<string> $sources, string $rules)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> pendingFor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> waitingFor(string $actorId)
 *
 * @mixin \Eloquent
 */
#[Table('artifact_screens')]
#[RawData('the decoded JSON of the column, read here alone', 'left_out')]
final class ArtifactScreen extends RootModel
{
    /**
     * How many characters of a digest or a writer's number stand in the address of a frame.
     */
    private const int MADE_LENGTH = 12;

    /**
     * How often a screen is given back before it is given up.
     */
    public const int TRY_LIMIT = 3;

    /**
     * {@inheritDoc}
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['state' => ScreenState::Waiting];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'rules' => ClearableOption::class,
            'state' => ScreenState::class,
            'file_digest' => ClearableOption::class,
            'left_out' => 'array',
            'reason' => ClearableOption::class,
            'claim_id' => ClearableOption::class,
            'claimed_at' => 'datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A screen of the version that waits to be made.
     */
    public static function create(ArtifactVersion $version, ScreenPlan $plan): self
    {
        $screen = new self();

        $screen->version_id = $version->id;
        $screen->name = $plan->name;
        $screen->title = $plan->title;
        $screen->width = $plan->width;
        $screen->height = $plan->height;
        $screen->position = $plan->position;
        $screen->source_digest = $plan->sourceDigest;

        $screen->save();

        return $screen;
    }

    // ----------[ Mutations ]----------

    /**
     * Takes over what came of another screen with the same source, so it is not made again.
     */
    public function copyOutcomeOf(self $made): void
    {
        $this->setRawAttributes([
            ...$this->getAttributes(),
            ...array_intersect_key($made->getAttributes(), array_flip([
                'rules',
                'state',
                'file_digest',
                'file_size',
                'left_out',
                'reason',
                'took_ms',
            ])),
        ]);

        $this->save();
    }

    /**
     * Marks the screens of the artifact's other versions that still wait as not to be made.
     */
    public static function supersede(ArtifactVersion $newest): void
    {
        self::query()->forArtifact($newest->artifact_id)->where('version_id', '!=', $newest->id)
            ->where('state', ScreenState::Waiting)
            ->update(['state' => ScreenState::Unmade]);
    }

    /**
     * Gives the claim up to the limit of the waiting screens of one version of the actor, the oldest version first.
     */
    public static function claim(string $actorId, string $claimId, int $limit): void
    {
        $oldest = self::query()->waitingFor($actorId)->orderBy('id')->first();

        if ($oldest === null) {
            return;
        }

        $ids = self::query()->where('version_id', $oldest->version_id)->where('state', ScreenState::Waiting)
            ->orderBy('position')->limit($limit)->pluck('id');

        self::query()->whereKey($ids->all())->where('state', ScreenState::Waiting)->update([
            'state' => ScreenState::Writing,
            'claim_id' => $claimId,
            'claimed_at' => CarbonImmutable::now(),
        ]);
    }

    /**
     * Those of the versions that still have a screen that waits or is being made.
     *
     * @param  list<string>  $versionIds
     * @return list<string>
     */
    public static function pendingVersionsAmong(array $versionIds): array
    {
        if ($versionIds === []) {
            return [];
        }

        return self::query()->whereIn('version_id', $versionIds)
            ->whereIn('state', [ScreenState::Waiting, ScreenState::Writing])
            ->distinct()->pluck('version_id')->values()->all();
    }

    /**
     * Lets the screens wait again that a lost worker was writing, and gives up those lost too often. Gives the versions
     * of those given up, apart for those never made before and those made before.
     *
     * @param  list<string>  $ids
     * @return GivenUpVersions
     */
    public static function giveBack(array $ids): GivenUpVersions
    {
        $lost = self::query()->whereKey($ids)->where('state', ScreenState::Writing)
            ->where('times_given_back', '>=', self::TRY_LIMIT - 1);

        $versions = new GivenUpVersions(
            (clone $lost)->whereNull('left_out')->pluck('version_id')->unique()->values()->all(),
            (clone $lost)->whereNotNull('left_out')->pluck('version_id')->unique()->values()->all(),
        );

        $lost->update([
            'state' => ScreenState::NotShown,
            'reason' => ScreenFault::KeptFailing->value,
            'times_given_back' => self::TRY_LIMIT,
            'claim_id' => null,
            'claimed_at' => null,
        ]);

        self::query()->whereKey($ids)->where('state', ScreenState::Writing)
            ->increment('times_given_back', 1, [
                'state' => ScreenState::Waiting,
                'claim_id' => null,
                'claimed_at' => null,
            ]);

        return $versions;
    }

    /**
     * Keeps what came of the screen, only while the claim still holds it; false when it does not.
     */
    public function record(ScreenOutcome $outcome, string $claimId, string $rules): bool
    {
        $isShown = $outcome->fileDigest->isDefined();

        $recorded = self::query()->whereKey($this->id)->where('claim_id', $claimId)
            ->where('state', ScreenState::Writing)
            ->update([
                'state' => $isShown ? ScreenState::Shown : ScreenState::NotShown,
                'rules' => $outcome->isRemembered ? $rules : null,
                'file_digest' => $outcome->fileDigest->getOrElse(null),
                'file_size' => $isShown ? $outcome->fileSize : null,
                'left_out' => json_encode([
                    'notes' => $outcome->leftOut,
                    'more' => $outcome->more,
                ], JSON_THROW_ON_ERROR),
                'reason' => $outcome->reason->getOrElse(null),
                'took_ms' => $outcome->tookMs,
                'claim_id' => null,
            ]);

        return $recorded === 1;
    }

    /**
     * Gives up the screens of the version that still wait, for the reason.
     */
    public static function giveUp(string $versionId, string $reason): void
    {
        self::query()->where('version_id', $versionId)->where('state', ScreenState::Waiting)
            ->update([
                'state' => ScreenState::NotShown,
                'reason' => $reason,
            ]);
    }

    /**
     * Lets a made or given up screen wait again, only while it is still as it was read; false when it is not. What was
     * left out stays, which marks a screen as made before.
     */
    public function makeAnew(): bool
    {
        $changed = self::query()->whereKey($this->id)->where('state', $this->state)->update([
            'state' => ScreenState::Waiting,
            'rules' => null,
            'file_digest' => null,
            'file_size' => null,
            'reason' => null,
            'took_ms' => null,
            'times_given_back' => 0,
        ]);

        return $changed === 1;
    }

    // ----------[ Predicates ]----------

    /**
     * What the screen does not show of what it was given; empty before it was made.
     *
     * @return list<LeftOutNote>
     */
    public function leftOutNotes(): array
    {
        return array_values(array_map(LeftOutNote::stored(...), $this->left_out['notes'] ?? []));
    }

    /**
     * Whether the screen waits to be made or is being made.
     */
    public function isWaiting(): bool
    {
        return in_array($this->state, [ScreenState::Waiting, ScreenState::Writing], true);
    }

    /**
     * Whether the screen waits again because a worker that drew it was lost.
     */
    public function isTriedAgain(): bool
    {
        return $this->isWaiting() && $this->times_given_back > 0;
    }

    /**
     * Whether the screen was lost too often to be tried by itself again.
     */
    public function wasGivenUp(): bool
    {
        return $this->state->is(ScreenState::NotShown)
            && $this->reason->getOrElse('') === ScreenFault::KeptFailing->value;
    }

    /**
     * Whether another writer than the one of the number made or gave up the screen, or none did. A failure of the
     * journal itself is not, as only a publish tries it again.
     */
    public function isStale(string $rules): bool
    {
        return match ($this->state) {
            ScreenState::Waiting, ScreenState::Writing => false,
            ScreenState::Unmade => true,
            ScreenState::Shown => ! $this->isMadeBy($rules),
            ScreenState::NotShown => $this->rules->isDefined() && ! $this->isMadeBy($rules),
        };
    }

    /**
     * Whether the writer of the number made or gave up the screen.
     */
    public function isMadeBy(string $rules): bool
    {
        return $this->rules->filter(static fn (string $made): bool => $made === $rules)->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * The query of the address of its frame, which differs each time the screen is made anew.
     *
     * @return array<string, string>
     */
    public function madeParts(): array
    {
        $parts = [];

        foreach ($this->file_digest as $digest) {
            $parts['made'] = substr($digest, 0, self::MADE_LENGTH);
        }

        foreach ($this->rules as $rules) {
            $parts['writer'] = substr($rules, 0, self::MADE_LENGTH);
        }

        return $parts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ArtifactScreenResource
    {
        return ArtifactScreenResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the screens to those of the version, in their order.
     *
     * @param  Builder<self>  $query
     * @param  string  $versionId
     */
    #[Scope]
    protected function forVersion(Builder $query, string $versionId): void
    {
        $query->where('version_id', $versionId)->orderBy('position');
    }

    /**
     * Limits the screens to those of any version of the artifact.
     *
     * @param  Builder<self>  $query
     * @param  string  $artifactId
     */
    #[Scope]
    protected function forArtifact(Builder $query, string $artifactId): void
    {
        $query->whereIn('version_id', static fn (Query\Builder $versions): Query\Builder => $versions
            ->from('artifact_versions')->select('id')->where('artifact_id', $artifactId));
    }

    /**
     * Limits the screens to those of versions the actor made that are not yet made or given up.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function pendingFor(Builder $query, string $actorId): void
    {
        $query->whereIn('state', [ScreenState::Waiting, ScreenState::Writing])
            ->whereIn('version_id', static fn (Query\Builder $versions): Query\Builder => $versions
                ->from('artifact_versions')->select('id')->where('actor_id', $actorId));
    }

    /**
     * Limits the screens to those of the actor's versions that wait.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function waitingFor(Builder $query, string $actorId): void
    {
        $query->scopes(['pendingFor' => [$actorId]])->where('state', ScreenState::Waiting);
    }

    /**
     * Limits the screens to those the claim holds, in their order.
     *
     * @param  Builder<self>  $query
     * @param  string  $claimId
     */
    #[Scope]
    protected function claimedBy(Builder $query, string $claimId): void
    {
        $query->where('claim_id', $claimId)->orderBy('position');
    }

    /**
     * Limits the screens to those whose finished file is one of the digests.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $digests
     */
    #[Scope]
    protected function forFiles(Builder $query, array $digests): void
    {
        $query->whereIn('file_digest', $digests);
    }

    /**
     * Limits the screens to those of the sources that the writer of the number made or gave up.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $sources
     * @param  string  $rules
     */
    #[Scope]
    protected function madeFrom(Builder $query, array $sources, string $rules): void
    {
        $query->whereIn('source_digest', $sources)->where('rules', $rules)
            ->whereIn('state', [ScreenState::Shown, ScreenState::NotShown]);
    }
}
