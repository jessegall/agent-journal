<?php

declare(strict_types=1);

namespace Domain\Toolkits\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use Domain\Toolkits\Data\ArrangeToolkitSelectionData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Data\ToolkitManifestData;
use Domain\Toolkits\Dto\EntryTree;
use Domain\Toolkits\Dto\SelectionReview;
use Domain\Toolkits\Dto\TargetChange;
use Domain\Toolkits\Enums\SelectionMode;
use Domain\Toolkits\Events\ToolkitSelectionChanged;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\Concerns\Api\ToolkitSelectionRelationApi;
use Domain\Toolkits\Resources\ToolkitSelectionResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * What one profile chose from the catalogue: the version of the choice it applied and the keys that choice reaches, a
 * draft being edited, and every Save as a numbered choice. It stays, retired, when the profile is deleted.
 *
 * @property string $id
 * @property string $profile_id
 * @property int $version
 * @property int $applied_version
 * @property list<string> $applied_keys
 * @property Option<ToolkitManifestData> $draft
 * @property Option<string> $draft_actor_id
 * @property Option<string> $draft_at
 * @property Option<string> $last_provider
 * @property Option<string> $retired_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property list<string> $arrangement
 * @property-read Collection<int, ToolkitChoice> $choices
 * @property-read int|null $choices_count
 * @property-read ToolkitChoice|null $latestChoice
 *
 * @method static \App\Engine\Domains\ModelQuery<static> active()
 * @method static \App\Engine\Domains\ModelQuery<static> forProfile(string $profileId)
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
     * @column applied_keys list<string>
     * @column arrangement list<string>
     * @column draft \PhpOption\Option<\Domain\Toolkits\Data\ToolkitManifestData>
     * @column draft_actor_id \PhpOption\Option<string>
     * @column draft_at \PhpOption\Option<string>
     * @column last_provider \PhpOption\Option<string>
     * @column retired_at \PhpOption\Option<string>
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
            'draft' => OptionCast::class.':'.ToolkitManifestData::class,
            'draft_actor_id' => OptionCast::class,
            'draft_at' => OptionCast::class,
            'last_provider' => OptionCast::class,
            'retired_at' => OptionCast::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The selection of the reviewed profile, at version 0 with no choice applied.
     */
    public static function create(SelectionReview $review): self
    {
        $selection = new self();

        $selection->profile_id = $review->profileId;

        $selection->save();

        return $selection;
    }

    // ----------[ Mutations ]----------

    /**
     * Records a reviewed Save: a draft keeps its manifest and author, a discard drops the draft, and a Save or a
     * restore appends a numbered choice that new starts use.
     *
     * @throws ToolkitRefused
     */
    public function saveChoice(Actor $actor, SelectionReview $review): void
    {
        $this->assertCurrent($review);

        $this->version++;
        $this->draft = None::create();
        $this->draft_actor_id = None::create();
        $this->draft_at = None::create();

        if ($review->mode->is(SelectionMode::Draft)) {
            $this->draft = new Some($review->manifest);
            $this->draft_actor_id = new Some($actor->getKey());
            $this->draft_at = new Some(now()->toIso8601String());
        }

        if ($review->mode->isApplying()) {
            $this->applied_version = $this->version;
            $this->applied_keys = $review->manifest->keys();
            $this->arrangement = $review->arrangement;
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
     * Applies a reconcile: retires the selection of a profile that is gone, or notes the driver its builds are for.
     */
    public function reconcile(TargetChange $change): void
    {
        if ($change->isProfileGone) {
            $this->retire();

            return;
        }

        $this->last_provider = $change->provider;

        $this->save();
    }

    /**
     * Retires the selection of a profile that is gone: it no longer keeps entries in use and loses its draft, and its
     * choices stay readable.
     */
    public function retire(): void
    {
        $this->version++;
        $this->retired_at = new Some(now()->toIso8601String());
        $this->applied_keys = [];
        $this->draft = None::create();
        $this->draft_actor_id = None::create();
        $this->draft_at = None::create();

        $this->save();

        $this->raise(new ToolkitSelectionChanged($this->id, $this->version));
    }

    // ----------[ Getters ]----------

    /**
     * Everything the applied choice reaches; nothing before the first Save.
     */
    public function tree(): EntryTree
    {
        return $this->latestChoice?->manifest->tree() ?? new EntryTree([]);
    }

    /**
     * The toolkits of the applied choice from the top of the image down, in the order their owner gave them; one without
     * a place yet stands on top.
     *
     * @return list<FrozenEntryData>
     */
    public function stack(): array
    {
        $chosen = $this->latestChoice?->manifest->chosenToolkits() ?? [];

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
     * @return HasMany<ToolkitChoice, $this>
     */
    public function choicesNumbered(int $number): HasMany
    {
        return $this->choices()->where('number', $number);
    }

    /**
     * The choices saved last, newest first.
     *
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

    // ----------[ Asserts ]----------

    /**
     * Refuses a Save made from an older version, one whose review changed since its author saw it, and a discard
     * without a draft.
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
        return $this->placeOf($first) <=> $this->placeOf($second);
    }

    /**
     * The place its owner gave the toolkit; before all others for one without a place.
     */
    private function placeOf(FrozenEntryData $toolkit): int
    {
        $place = array_search($toolkit->reference->key, $this->arrangement, true);

        if ($place === false) {
            return -1;
        }

        return (int) $place;
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the selections to the one of the profile.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forProfile(Builder $query, string $profileId): void
    {
        $query->where('profile_id', $profileId);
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
