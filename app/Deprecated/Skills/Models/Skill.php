<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Models;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Concerns\HasNumber;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\Contracts\Numbered;
use App\Deprecated\Records\Models\NumberGroup;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Skills\Dtos\SkillKey;
use App\Deprecated\Skills\Events\SkillsChanged;
use App\Deprecated\Skills\Exceptions\SkillMissing;
use App\Deprecated\Skills\Exceptions\SkillRetired;
use App\Deprecated\Skills\Exceptions\SkillRevisionConflict;
use App\Deprecated\Skills\Models\Concerns\Api\SkillRelationApi;
use App\Deprecated\Skills\Resources\SkillResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Deprecated\Skills\Models\SkillRevision;
use App\Deprecated\Skills\Models\SkillRefreshRequest;
use App\Deprecated\Skills\Models\SkillRequest;

/**
 * @property string $id
 * @property string $number_group_id
 * @property int $number
 * @property string $key
 * @property string $owner_type
 * @property string $owner_id
 * @property string|null $environment
 * @property string|null $current_revision_id
 * @property CarbonImmutable|null $retired_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read SkillRevision|null $currentRevision
 * @property-read int $next_revision_number
 * @property-read NumberGroup $numberGroup
 * @property-read RecordMetadata $record_metadata
 * @property-read Collection<int, SkillRequest> $requests
 * @property-read int|null $requests_count
 * @property-read Collection<int, SkillRevision> $revisions
 * @property-read int|null $revisions_count
 * @property-read SkillKey $skill_key
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class Skill extends JournalModel implements Numbered, RootModel
{
    use HasNumber;
    use Linkable;
    use SkillRelationApi;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'retired_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new stored skill under its key, owned by the actor that creates it; it has no revision yet.
     */
    public static function create(SkillKey $key, ActorReference $owner, string|null $environment = null): self
    {
        $skill = new self();
        $skill->key = $key->key;
        $skill->owner_type = $owner->type;
        $skill->owner_id = $owner->id;
        $skill->environment = $environment;
        $skill->saveAndAssert();

        return $skill;
    }

    // ----------[ Mutations ]----------

    /**
     * Makes the revision just written the skill's current one, and announces the change.
     */
    public function makeCurrent(SkillRevision $revision): void
    {
        $this->current_revision_id = $revision->id;
        $this->saveAndAssert();
        SkillRefreshRequest::createForRevision($revision);
        $this->raise(new SkillsChanged($this->id, $revision->revision));
    }

    /**
     * Takes the skill out of every future selection; its revisions stay readable.
     */
    public function retire(SkillRevision $revision): void
    {
        $this->retired_at = CarbonImmutable::now();
        $this->saveAndAssert();
        SkillRefreshRequest::createForRetirement($revision);
        $this->raise(new SkillsChanged($this->id, $revision->revision));
    }

    // ----------[ Predicates ]----------

    public function isOwnedBy(ActorReference $actor): bool
    {
        return $this->owner_type === $actor->type && $this->owner_id === $actor->id;
    }

    public function isRetired(): bool
    {
        return $this->retired_at !== null;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): SkillResource
    {
        return SkillResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * The number a new revision of the skill takes.
     *
     * @return Attribute<int, never>
     */
    protected function nextRevisionNumber(): Attribute
    {
        return Accessor::get(fn () => (int) $this->revisions()->max('revision') + 1);
    }

    /**
     * @return Attribute<SkillKey, never>
     */
    protected function skillKey(): Attribute
    {
        return Accessor::get(fn () => SkillKey::fromString($this->key));
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<SkillRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(SkillRevision::class);
    }

    /**
     * @return BelongsTo<SkillRevision, $this>
     */
    public function currentRevision(): BelongsTo
    {
        return $this->belongsTo(SkillRevision::class, 'current_revision_id');
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a skill that has no revision yet.
     *
     * @phpstan-assert !null $this->currentRevision
     *
     * @throws SkillMissing
     */
    public function assertHasRevision(): void
    {
        if ($this->currentRevision === null) {
            throw SkillMissing::for($this->skill_key);
        }
    }

    /**
     * Refuses a write to a retired skill, or one made against a revision that is no longer current.
     *
     * @throws SkillRetired
     * @throws SkillRevisionConflict
     */
    public function assertWritableAt(SkillRevision $revision, int $expectedRevision): void
    {
        if ($this->isRetired()) {
            throw SkillRetired::for($this->key);
        }

        $latest = $revision->revision;

        if ($this->hasChangedRevision($latest, $expectedRevision)) {
            throw SkillRevisionConflict::latest($this->key, $latest);
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Skills visible in this environment: those of the whole installation and those of the environment itself.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function visibleIn(Builder $query, string $environment): void
    {
        $query->where(
            fn (Builder $visible) => $visible->whereNull('environment')->orWhere('environment', $environment),
        );
    }

    /**
     * The skill of that key.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function withKey(Builder $query, SkillKey $key): void
    {
        $query->where('key', $key->key);
    }

    /**
     * The skills not retired.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unretired(Builder $query): void
    {
        $query->whereNull('retired_at');
    }

    /**
     * The skills in the order of their key.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inKeyOrder(Builder $query): void
    {
        $query->orderBy('key');
    }

    /**
     * The number group the record belongs to.
     *
     * @return BelongsTo<NumberGroup, $this>
     */
    public function numberGroup(): BelongsTo
    {
        return $this->belongsTo(NumberGroup::class, 'number_group_id');
    }

    /**
     * The requests of the record.
     *
     * @return HasMany<SkillRequest, $this>
     */
    public function requests(): HasMany
    {
        return $this->hasMany(SkillRequest::class, 'skill_id');
    }

    private function hasChangedRevision(int $latest, int $expectedRevision): bool
    {
        return $latest !== $expectedRevision;
    }

    /**
     * Source, current revision, targets, availability and delivery, each on its own line.
     *
     * @return list<string>
     */
    public function statusLines(): array
    {
        $this->assertHasRevision();
        $current = $this->currentRevision;

        return [
            'Source: stored',
            "Current revision: {$current->revision}",
            'Targets: '.$current->condition->toJson(JSON_UNESCAPED_SLASHES),
            'Availability: '.($this->isRetired() ? 'retired' : 'available'),
            'Delivery: not yet delivered to any agent',
        ];
    }
}
