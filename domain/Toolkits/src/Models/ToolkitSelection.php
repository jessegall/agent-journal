<?php

declare(strict_types=1);

namespace Domain\Toolkits\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Actors\Models;
use Domain\Profiles\Models\Profile;
use Domain\Toolkits\Data\ArrangeToolkitSelectionData;
use Domain\Toolkits\Data\BuildTargetData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Data\ToolkitManifestData;
use Domain\Toolkits\Dto\BuildRequest;
use Domain\Toolkits\Dto\EntryTree;
use Domain\Toolkits\Dto\ProfileTarget;
use Domain\Toolkits\Dto\SelectionReview;
use Domain\Toolkits\Dto\TargetChange;
use Domain\Toolkits\Enums\SelectionMode;
use Domain\Toolkits\Events\ToolkitSelectionChanged;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Jobs\ObserveToolkitTarget;
use Domain\Toolkits\Models\Concerns\Api\ToolkitSelectionRelationApi;
use Domain\Toolkits\Resources\ToolkitSelectionResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Override;

/**
 * What one profile chose from the catalogue: the version of the choice it applied and the keys that choice reaches, a
 * draft being edited, and every Save as a numbered choice. It stays, retired, when the profile is deleted.
 *
 * @property string $id
 * @property string $profile_id
 * @property int $version
 * @property int $applied_version
 * @property list<string> $applied_keys
 * @property-read ClearableOption<ToolkitManifestData> $draft
 * @property-write ToolkitManifestData|Option<ToolkitManifestData> $draft
 * @property-read ClearableOption<string> $draft_actor_id
 * @property-write string|Option<string> $draft_actor_id
 * @property-read ClearableOption<string> $draft_at
 * @property-write string|Option<string>|\DateTimeInterface $draft_at
 * @property-read ClearableOption<string> $last_provider
 * @property-write string|Option<string> $last_provider
 * @property-read ClearableOption<string> $retired_at
 * @property-write string|Option<string>|\DateTimeInterface $retired_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property list<string> $arrangement
 * @property-read ClearableOption<string> $applied_digest
 * @property-write string|Option<string> $applied_digest
 * @property-read Collection<int, ToolkitBuild> $appliedBuilds
 * @property-read int|null $applied_builds_count
 * @property-read Collection<int, ToolkitChoice> $choices
 * @property-read int|null $choices_count
 * @property-read Models\Actor|null $draftActor
 * @property-read ToolkitChoice|null $latestChoice
 * @property-read Profile $profile
 *
 * @method static \App\Engine\Domains\ModelQuery<static> active()
 * @method static \App\Engine\Domains\ModelQuery<static> forProfile(string $profileId)
 * @method static \App\Engine\Domains\ModelQuery<static> forProfiles(list<string> $profileIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> orderedByProfile()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> usingAnyKey(list<string> $keys)
 * @method static \App\Engine\Domains\ModelQuery<static> usingKey(string $key)
 * @method static \App\Engine\Domains\ModelQuery<static> withPrograms()
 *
 * @mixin \Eloquent
 */
#[Table('toolkit_selections')]
final class ToolkitSelection extends RootModel
{
    use ToolkitSelectionRelationApi;

    /**
     * @var array<string, int|string>
     */
    protected $attributes = [
        'version' => 0,
        'applied_version' => 0,
        'applied_keys' => '[]',
        'arrangement' => '[]',
    ];

    /**
     * @column applied_digest \App\Engine\Options\ClearableOption<string>
     * @column applied_keys list<string>
     * @column arrangement list<string>
     * @column draft \App\Engine\Options\ClearableOption<\Domain\Toolkits\Data\ToolkitManifestData>
     * @column draft_actor_id \App\Engine\Options\ClearableOption<string>
     * @column draft_at \App\Engine\Options\ClearableOption<string>
     * @column last_provider \App\Engine\Options\ClearableOption<string>
     * @column retired_at \App\Engine\Options\ClearableOption<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'applied_version' => 'integer',
            'applied_keys' => 'array',
            'arrangement' => 'array',
            'applied_digest' => ClearableOption::class,
            'draft' => ClearableOption::asCast(ToolkitManifestData::class),
            'draft_actor_id' => ClearableOption::class,
            'draft_at' => ClearableOption::class,
            'last_provider' => ClearableOption::class,
            'retired_at' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The selection of the reviewed profile, at version 0 with no choice applied.
     */
    public static function create(SelectionReview $review): self
    {
        $selection = new self();

        $selection->fillColumnsFrom($review, 'profileId');

        $selection->save();

        return $selection;
    }

    // ----------[ Mutations ]----------

    /**
     * Records a reviewed Save: a draft keeps its manifest and author, a discard drops the draft, and a Save or a
     * restore appends a numbered choice that new starts use.
     *
     * @param  Actor  $actor
     * @param  SelectionReview  $review
     *
     * @throws ToolkitRefused
     */
    public function saveChoice(Actor $actor, SelectionReview $review): void
    {
        $this->assertCurrent($review);

        $this->version++;

        $this->clearAll($this->draft, $this->draft_actor_id, $this->draft_at);

        if ($review->mode->is(SelectionMode::Draft)) {
            $this->draft = $review->manifest;

            $this->setDraftActor($actor);

            $this->draft_at = now();
        }

        if ($review->mode->isApplying()) {
            $this->applied_version = $this->version;
            $this->applied_keys = $review->manifest->keys();
            $this->applied_digest = $review->manifest->digest;

            $this->fillColumnsFrom($review, 'arrangement');
        }

        $this->save();

        if ($review->mode->isApplying()) {
            $this->createChoice($actor, $review);
        }

        $this->raise(new ToolkitSelectionChanged($this->id, $this->version));
    }

    /**
     * Keeps the order its owner gave the toolkits, which is no new version, as it changes nothing for agents.
     */
    public function arrange(ArrangeToolkitSelectionData $data): void
    {
        $this->fillFromData($data);

        $this->save();

        $this->raise(new ToolkitSelectionChanged($this->id, $this->version));
    }

    /**
     * Reconciles the selection with its profile and that profile's target: retires it when the profile is gone, or
     * notes the driver its builds are for, and gives back the work that follows.
     */
    public function reconcileWith(ProfileTarget $profileTarget): TargetChange
    {
        if ($profileTarget->provider->isEmpty()) {
            $this->retire();

            return TargetChange::none();
        }

        $this->last_provider = $profileTarget->provider;

        $this->save();

        return TargetChange::from([
            'request' => $this->buildRequestFor($profileTarget),
            'observation' => $this->observationFor($profileTarget),
        ]);
    }

    /**
     * Retires the selection of a profile that is gone: it no longer keeps entries in use and loses its draft, and its
     * choices stay readable.
     */
    public function retire(): void
    {
        $this->version++;
        $this->retired_at = now();
        $this->applied_keys = [];

        $this->clearAll($this->draft, $this->draft_actor_id, $this->draft_at, $this->applied_digest);

        $this->save();

        $this->raise(new ToolkitSelectionChanged($this->id, $this->version));
    }

    // ----------[ Relations ]----------

    /**
     * Every Save of the selection, the first one included.
     *
     * @return HasMany<ToolkitChoice, $this>
     */
    public function choices(): HasMany
    {
        return $this->hasMany(ToolkitChoice::class);
    }

    /**
     * The choice of the number, when the selection saved it.
     *
     * @param  int  $number
     * @return HasMany<ToolkitChoice, $this>
     */
    public function choicesNumbered(int $number): HasMany
    {
        return $this->choices()->where('number', $number);
    }

    /**
     * The choices saved last, newest first.
     *
     * @param  int  $limit
     * @return HasMany<ToolkitChoice, $this>
     */
    public function newestChoices(int $limit): HasMany
    {
        return $this->choices()->orderByDesc('number')->limit($limit);
    }

    /**
     * The selection's newest choice.
     *
     * @return HasOne<ToolkitChoice, $this>
     */
    public function latestChoice(): HasOne
    {
        return $this->hasOne(ToolkitChoice::class)->ofMany('number', 'max');
    }

    /**
     * The profile of the toolkit selection.
     *
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * The draft actor of the toolkit selection.
     *
     * @return BelongsTo<Models\Actor, $this>
     */
    public function draftActor(): BelongsTo
    {
        return $this->belongsTo(Models\Actor::class);
    }

    // ----------[ Getters ]----------

    /**
     * Everything the applied choice reaches; nothing before the first Save.
     */
    public function tree(): EntryTree
    {
        return $this->latestChoice?->manifest->tree() ?? EntryTree::from(['entries' => []]);
    }

    /**
     * The toolkits of the applied choice from the top of the image down, in the order their owner gave them; one without
     * a place yet stands on top.
     *
     * @return list<FrozenEntryData>
     */
    public function stack(): array
    {
        $chosen = Option::fromValue($this->latestChoice)
            ->map(static fn (ToolkitChoice $choice): array => $choice->manifest->chosenToolkits())
            ->getOrElse([]);

        usort($chosen, $this->inArrangement(...));

        return $chosen;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ToolkitSelectionResource
    {
        return ToolkitSelectionResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a Save made from an older version, one whose review changed since its author saw it, and a discard
     * without a draft.
     *
     * @param  SelectionReview  $review
     *
     * @throws ToolkitRefused
     */
    private function assertCurrent(SelectionReview $review): void
    {
        if ($review->expectedVersion !== $this->version) {
            throw ToolkitRefused::stale();
        }

        if ($review->fingerprint !== $review->givenFingerprint) {
            throw ToolkitRefused::previewChanged();
        }

        if ($review->mode->is(SelectionMode::Discard) && $this->draft->isEmpty()) {
            throw ToolkitRefused::noDraft();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Which of two toolkits its owner placed higher.
     */
    private function inArrangement(FrozenEntryData $first, FrozenEntryData $second): int
    {
        return $this->positionOf($first) <=> $this->positionOf($second);
    }

    /**
     * The place its owner gave the toolkit; before all others for one without a place.
     */
    private function positionOf(FrozenEntryData $toolkit): int
    {
        $position = array_search($toolkit->reference->key, $this->arrangement, true);

        if ($position === false) {
            return -1;
        }

        return (int) $position;
    }

    /**
     * The build the applied choice needs on the profile's target; none for an empty choice, which needs no build, while
     * the target is not known, or when the build is there already.
     *
     * @param  ProfileTarget  $profileTarget
     * @return Option<BuildRequest>
     */
    private function buildRequestFor(ProfileTarget $profileTarget): Option
    {
        if (! $this->needsBuild($profileTarget)) {
            return None::create();
        }

        return $profileTarget->target->map($this->buildRequestOn(...));
    }

    /**
     * Whether it needs build.
     */
    private function needsBuild(ProfileTarget $profileTarget): bool
    {
        return $this->applied_keys !== [] && ! $profileTarget->isBuilt;
    }

    /**
     * The build of the applied choice on the target.
     */
    private function buildRequestOn(BuildTargetData $target): BuildRequest
    {
        $choice = $this->getChoicesNumbered($this->applied_version)->sole();

        return BuildRequest::from([
            'manifest' => $choice->manifest,
            'selectionDigest' => $choice->digest,
            'target' => $target,
            'targetDigest' => $target->digest(),
        ]);
    }

    /**
     * The observation of the driver's target the selection waits for: while it has a choice to build and the target
     * is not known yet.
     *
     * @param  ProfileTarget  $profileTarget
     * @return Option<ObserveToolkitTarget>
     */
    private function observationFor(ProfileTarget $profileTarget): Option
    {
        if (! $this->isWaiting($profileTarget)) {
            return None::create();
        }

        return new Some(new ObserveToolkitTarget($this->profile_id, $profileTarget->provider->get()));
    }

    /**
     * Whether it is waiting.
     */
    private function isWaiting(ProfileTarget $profileTarget): bool
    {
        return $this->applied_keys !== [] && $profileTarget->target->isEmpty();
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the selections to the one of the profile.
     *
     * @param  Builder<self>  $query
     * @param  string  $profileId
     */
    #[Scope]
    protected function forProfile(Builder $query, string $profileId): void
    {
        $query->where('profile_id', $profileId);
    }

    /**
     * Limits the selections to those of the profiles.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $profileIds
     */
    #[Scope]
    protected function forProfiles(Builder $query, array $profileIds): void
    {
        $query->whereIn('profile_id', $profileIds);
    }

    /**
     * Limits the selections to those not retired.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('retired_at');
    }

    /**
     * Limits the selections to those whose applied choice holds any entry.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withPrograms(Builder $query): void
    {
        $query->whereJsonLength('applied_keys', '>', 0);
    }

    /**
     * Limits the selections to those whose applied choice reaches the key.
     *
     * @param  Builder<self>  $query
     * @param  string  $key
     */
    #[Scope]
    protected function usingKey(Builder $query, string $key): void
    {
        $query->whereJsonContains('applied_keys', $key);
    }

    /**
     * Limits the selections to those whose applied choice reaches any of the keys.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $keys
     */
    #[Scope]
    protected function usingAnyKey(Builder $query, array $keys): void
    {
        $query->where(static function (Builder $users) use ($keys): void {
            foreach ($keys as $key) {
                $users->orWhereJsonContains('applied_keys', $key);
            }
        });
    }

    /**
     * Orders the selections by profile.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function orderedByProfile(Builder $query): void
    {
        $query->orderBy('profile_id');
    }
}
