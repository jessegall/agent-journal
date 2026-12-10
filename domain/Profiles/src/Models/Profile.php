<?php

declare(strict_types=1);

namespace Domain\Profiles\Models;

use App\Actors\ActorReference;
use App\Actors\Enums\ActorAbility;
use App\Agents\Resources\ProfileResource;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\Attributes\ReadOnlyRelation;
use App\Models\Support\Attributes\ResolverNarrowing;
use App\Models\Support\Casts\StringValueCast;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use App\Sessions\Data\ProfileBase;
use App\Sessions\Data\ProfileSnapshot;
use App\Sessions\Exceptions\ProfileMissing;
use App\Sessions\Support\StartProfileKey;
use App\Skills\Dtos\SkillKey;
use App\Skills\Enums\SkillAccess;
use Carbon\CarbonImmutable;
use Domain\Profiles\Data\ProfileSettingsData;
use Domain\Profiles\Events\ProfileActivated;
use Domain\Profiles\Events\ProfileRetired;
use Domain\Profiles\Events\ProfileRevisionUsed;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Profiles\Models\Concerns\Api\ProfileRelationApi;
use Domain\Profiles\Policies\ProfilePolicy;
use Domain\Scripts\Dtos\CompiledSource;
use Domain\Scripts\Models\ScriptEditorBinding;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PhpOption\Option;

/**
 * @property string $id
 * @property StartProfileKey $key
 * @property string $label
 * @property string $description
 * @property string|null $current_revision_id
 * @property CarbonImmutable|null $retired_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read ProfileRevision|null $currentRevision
 * @property-read int $next_revision_number
 * @property-read Collection<int, ProfileSkill> $profileSkills
 * @property-read int|null $profile_skills_count
 * @property-read RecordMetadata $record_metadata
 * @property-read Collection<int, ProfileRevisionRetirement> $retirements
 * @property-read int|null $retirements_count
 * @property-read Collection<int, ProfileRevision> $revisions
 * @property-read int|null $revisions_count
 * @property-read Collection<int, ScriptEditorBinding> $scriptEditorBindings
 * @property-read int|null $script_editor_bindings_count
 * @property-read Collection<int, ProfileSkill> $skillAccesses
 * @property-read int|null $skill_accesses_count
 *
 * @mixin \Eloquent
 */
#[UsePolicy(ProfilePolicy::class)]
final class Profile extends JournalModel implements RootModel
{
    use Linkable;
    use ProfileRelationApi;

    /**
     * The most profiles a list of profiles shows.
     */
    public const int LIST_LIMIT = 100;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'key' => StringValueCast::class.':'.StartProfileKey::class,
            'retired_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new profile under the key, named and described, before its first revision.
     */
    public static function create(StartProfileKey $key, string $label, string $description): self
    {
        $profile = new self();
        $profile->key = $key;
        $profile->name($label, $description);
        $profile->saveAndAssert();

        return $profile;
    }

    // ----------[ Mutations ]----------

    /**
     * Sets the access the profile gives a skill: the usual access drops the profile's own record of it.
     */
    public function setSkillAccess(SkillKey $key, SkillAccess $access, ActorReference $actor): void
    {
        $known = $this->skillAccessOf($key);

        if ($this->isRemovingSkillOverride($known, $access)) {
            $this->deleteProfileSkill($known->get()->id);
        } elseif ($known->isDefined()) {
            $known->get()->changeAccess($access, $actor);
        } elseif ($access !== SkillAccess::Access) {
            $this->createProfileSkill($key, $access, $actor);
        }
    }

    /**
     * Puts the profile back into new starts under the label and description given, when it was retired.
     */
    public function activateAs(string $label, string $description): void
    {
        $this->name($label, $description);
        $this->retired_at = null;
        $this->saveAndAssert();
        $this->raise(new ProfileActivated($this->id));
    }

    /**
     * Makes the revision the one new starts of the profile run.
     */
    public function useRevision(ProfileRevision $revision): void
    {
        $this->current_revision_id = $revision->id;
        $this->saveAndAssert();
        $this->raise(new ProfileRevisionUsed($this->id, $revision->id));
    }

    /**
     * Takes the profile out of new starts; its key and revisions stay.
     */
    public function retire(): void
    {
        $this->retired_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new ProfileRetired($this->id));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the revision was retired already.
     */
    public function hasRetired(ProfileRevision $revision): bool
    {
        return $this->retirements->contains('profile_revision', $revision->revision);
    }

    public function isRetired(): bool
    {
        return $this->retired_at !== null;
    }

    /**
     * Whether the profile's revision with this number was retired.
     */
    public function isRevisionRetired(int $revision): bool
    {
        return $this->retirements()->ofRevisionNumber($revision)->exists();
    }

    // ----------[ Getters ]----------

    /**
     * The compiled script of the profile's revision of this number; refused when the profile has no such revision.
     */
    public function scriptAt(int $revision): CompiledSource
    {
        return $this->revisions()->atRevision($revision)->firstOrFail()->script;
    }

    /**
     * The access the profile gives each skill it sets one for, by skill key; a skill not listed has the usual access.
     *
     * @return array<string, SkillAccess>
     */
    public function skillAccessByKey(): array
    {
        return $this->skillAccesses->mapWithKeys(static fn (ProfileSkill $record) => [$record->skill_key => $record->access])->all();
    }

    /**
     * The access the profile set for this skill, none when it keeps the usual access.
     *
     * @return Option<ProfileSkill>
     */
    public function skillAccessOf(SkillKey $key): Option
    {
        return Option::fromValue($this->skillAccesses->first(static fn (ProfileSkill $record) => $record->skill_key === $key->key));
    }

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProfileResource
    {
        return ProfileResource::from($this);
    }

    /**
     * What the profile's current revision starts with.
     *
     * @throws ProfileMissing
     */
    public function activeSnapshot(): ProfileSnapshot
    {
        $this->assertHasRevision();

        return $this->currentRevision->snapshot($this->key);
    }

    // ----------[ Accessors ]----------

    /**
     * The number a new revision of the profile takes.
     *
     * @return Attribute<int, never>
     */
    protected function nextRevisionNumber(): Attribute
    {
        return Accessor::get(fn () => (int) $this->revisions()->max('revision') + 1);
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<ProfileSkill, $this>
     */
    public function skillAccesses(): HasMany
    {
        return $this->hasMany(ProfileSkill::class)->bySkillKey();
    }

    /**
     * @return HasMany<ProfileRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(ProfileRevision::class);
    }

    /**
     * @return BelongsTo<ProfileRevision, $this>
     */
    public function currentRevision(): BelongsTo
    {
        return $this->belongsTo(ProfileRevision::class, 'current_revision_id');
    }

    /**
     * @return HasMany<ProfileSkill, $this>
     */
    public function profileSkills(): HasMany
    {
        return $this->hasMany(ProfileSkill::class, 'profile_id');
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a profile that has no revision yet.
     *
     * @phpstan-assert !null $this->currentRevision
     *
     * @throws ProfileMissing
     */
    public function assertHasRevision(): void
    {
        if ($this->currentRevision === null) {
            throw ProfileMissing::for($this->key);
        }
    }

    /**
     * Refuses settings drafted against what the profile no longer is: a retired profile, another active revision, or
     * a skill whose access changed since.
     *
     * @throws ProfileDraftRefused
     */
    public function assertSettingsCurrent(int $activeRevision, ProfileSettingsData $settings): void
    {
        $active = $this->activeSnapshot();

        $isStale = $this->isRetired() || $active->revision !== $activeRevision;

        if ($isStale) {
            throw ProfileDraftRefused::settingsChanged();
        }

        $accesses = $this->skillAccessByKey();

        foreach ($settings->skills as $change) {
            $access = $accesses[$change->skill] ?? SkillAccess::Access;

            $hasChangedAccess = $access !== $change->expected;

            if ($hasChangedAccess) {
                throw ProfileDraftRefused::settingsChanged();
            }
        }
    }

    /**
     * The refusal of a profile key no profile has.
     */
    public static function missingWithKey(StartProfileKey $key): ProfileMissing
    {
        return ProfileMissing::for($key);
    }

    // ----------[ Scopes ]----------

    /**
     * The current revision of each profile named by its key, with the key beside it.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $keys
     */
    #[Scope]
    protected function currentRevisionsOf(Builder $query, array $keys): void
    {
        $query->whereIn('key', $keys)->select(['key', 'current_revision_id']);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function withKey(Builder $query, StartProfileKey $key): void
    {
        $query->where('key', $key->key);
    }

    /**
     * The profile with this key whose scripts the actor may edit: an agent edits only through a current binding.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function scriptsEditableBy(Builder $query, StartProfileKey $key, ActorReference $actor): void
    {
        $query->withKey($key);

        if (ActorAbility::EditsScriptsThroughBinding->isHeldBy($actor)) {
            $query->whereHas('scriptEditorBindings', static fn (Builder $bindings) => $bindings->current()->ofAgent($actor->id));
        }
    }

    /**
     * @param  Builder<self>  $query
     * @param  list<StartProfileKey>  $keys
     */
    #[Scope, ResolverNarrowing]
    protected function withKeys(Builder $query, array $keys): void
    {
        $texts = array_map(strval(...), $keys);

        $query->whereIn('key', $texts);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function unretired(Builder $query): void
    {
        $query->whereNull('retired_at');
    }

    /**
     * Names the profile as a reader sees it: its label and the sentence that describes it, empty when none was given.
     */
    public function name(string $label, string $description): void
    {
        $this->label = $label;
        $this->description = $description;
    }

    /**
     * The profiles the user sees and picks: every one but the system profiles only the journal runs.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function listed(Builder $query): void
    {
        $systemKeys = array_map(strval(...), ProfileBase::systemKeys());

        $query->whereNotIn('key', $systemKeys);
    }

    /**
     * The profiles the user sees, current and retired, by key, as many as a list shows, with their skill access.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function listPage(Builder $query): void
    {
        $query->listed()->inKeyOrder()->limit(self::LIST_LIMIT)->with('skillAccesses');
    }

    /**
     * The profiles in the order of their key.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function inKeyOrder(Builder $query): void
    {
        $query->orderBy('key');
    }

    /**
     * The retirements of the profile's revisions.
     *
     * @return HasMany<ProfileRevisionRetirement, $this>
     */
    public function retirements(): HasMany
    {
        return $this->hasMany(ProfileRevisionRetirement::class, 'profile_key', 'key');
    }

    /** @return HasMany<ScriptEditorBinding, $this> */
    #[ReadOnlyRelation]
    public function scriptEditorBindings(): HasMany
    {
        return $this->hasMany(ScriptEditorBinding::class, 'source_key', 'key');
    }

    /** @param  \PhpOption\Option<*>  $known */
    private function isRemovingSkillOverride(Option $known, SkillAccess $access): bool
    {
        return $known->isDefined() && $access === SkillAccess::Access;
    }
}
