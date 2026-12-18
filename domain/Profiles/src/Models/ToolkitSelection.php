<?php

declare(strict_types=1);

namespace Domain\Profiles\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use Domain\Core\Actors\Models;
use Domain\Profiles\Data\ArrangeToolkitSelectionData;
use Domain\Profiles\Dto\SelectionReview;
use Domain\Profiles\Enums\SelectionMode;
use Domain\Profiles\Events\ToolkitSelectionChanged;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Models\Concerns\Api\ToolkitSelectionRelationApi;
use Domain\Profiles\Resources\ToolkitSelectionResource;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Data\ToolkitManifestData;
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
 * @property string|null $last_provider
 * @property-read ClearableOption<string> $retired_at
 * @property-write string|Option<string>|\DateTimeInterface $retired_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property list<string> $arrangement
 * @property-read ClearableOption<string> $applied_digest
 * @property-write string|Option<string> $applied_digest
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
     * @throws ProfileRefused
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
     * The pins of the toolkits of the latest choice, from the top of the image down.
     *
     * @return list<string>
     */
    public function arrangedPins(): array
    {
        return array_map(static fn (FrozenEntryData $toolkit): string => $toolkit->reference->pin(), $this->stack());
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
     * @throws ProfileRefused
     */
    private function assertCurrent(SelectionReview $review): void
    {
        if ($review->expectedVersion !== $this->version) {
            throw ProfileRefused::toolkitsStale();
        }

        if ($review->fingerprint !== $review->givenFingerprint) {
            throw ProfileRefused::toolkitPreviewChanged();
        }

        if ($review->mode->is(SelectionMode::Discard) && $this->draft->isEmpty()) {
            throw ProfileRefused::noToolkitDraft();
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
