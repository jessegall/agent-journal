<?php

declare(strict_types=1);

namespace Domain\Profiles\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Casts\StringValueCast;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Carbon\CarbonImmutable;
use Domain\Profiles\Data\ProfileSettingsData;
use Domain\Profiles\Dtos\DraftReplacement;
use Domain\Profiles\Events\ProfileDraftChanged;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Profiles\Models\Concerns\Api\ProfileDraftRelationApi;
use Domain\Profiles\Resources\ProfileDraftResource;
use Domain\Profiles\Support\DraftLineReader;
use Domain\Scripts\Data\ScriptSource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property string $id
 * @property StartProfileKey $profile_key
 * @property int $revision
 * @property string|null $current_revision_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property ScriptSource|null $working_source
 * @property int $working_version
 * @property ProfileSettingsData|null $settings_draft
 * @property int $settings_version
 * @property int|null $base_active_revision
 * @property-read ProfileDraftRevision|null $currentRevision
 * @property-read Collection<int, ProfileDraftEdit> $edits
 * @property-read int|null $edits_count
 * @property-read RecordMetadata $record_metadata
 * @property-read Collection<int, ProfileDraftRevision> $revisions
 * @property-read int|null $revisions_count
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ProfileDraft extends JournalModel implements RootModel
{
    use Linkable;
    use ProfileDraftRelationApi;

    /**
     * The most saved edits a change may be behind and still be moved onto the working text.
     */
    private const int EDIT_LIMIT = 25;

    protected function casts(): array
    {
        return [
            'profile_key' => StringValueCast::class.':'.StartProfileKey::class,
            'revision' => 'integer',
            'working_version' => 'integer',
            'settings_version' => 'integer',
            'base_active_revision' => 'integer',
            'settings_draft' => ProfileSettingsData::class,
            'working_source' => ScriptSource::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The profile's empty draft. The caller has asked, under the lock of the drafts, that the profile has none yet.
     */
    public static function create(string $profile): self
    {
        $draft = new self();
        $id = strtolower((string) Str::ulid());
        $draft->setRawAttributes(['id' => $id, 'profile_key' => $profile]);
        $draft->saveAndAssert();

        return $draft;
    }

    // ----------[ Mutations ]----------

    /**
     * Stores the owner's pending settings against the specified active revision.
     */
    public function stageSettings(ProfileSettingsData $settings, int $version, int $activeRevision): int
    {
        $this->assertSettingsVersion($version);
        $this->settings_draft = $settings;
        $this->base_active_revision = $activeRevision;
        $this->settings_version++;
        $this->saveAndAssert();
        $this->raise(new ProfileDraftChanged($this->profile_key, $this->working_version, $this->revision));

        return $this->settings_version;
    }

    /**
     * Reads the pending settings only at the requested draft and active revisions.
     */
    public function settingsAt(int $version, int $activeRevision): ProfileSettingsData
    {
        $this->assertSettingsVersion($version);
        $this->assertStagedSettings($activeRevision);

        return $this->settings_draft;
    }

    /**
     * Clears the pending settings after their activation.
     */
    public function finishSettings(): int
    {
        $this->settings_draft = null;
        $this->base_active_revision = null;
        $this->settings_version++;
        $this->saveAndAssert();
        $this->raise(new ProfileDraftChanged($this->profile_key, $this->working_version, $this->revision));

        return $this->settings_version;
    }

    /**
     * Applies one versioned byte replacement to the shared working copy.
     */
    public function edit(DraftReplacement $change): void
    {
        $source = $this->workingSource();
        $change->assertMatches($source->text);
        $replacedLength = strlen($change->before);
        $text = substr_replace($source->text, $change->after, $change->start, $replacedLength);
        $changed = $source->withText($text);
        $this->replaceWorkingSource($changed);
    }

    /**
     * Puts the source in place of the draft's working source, as one new working version.
     */
    public function replaceWorkingSource(ScriptSource $source): void
    {
        $this->working_source = $source;
        $this->working_version++;
        $this->saveAndAssert();
        $this->raise(new ProfileDraftChanged($this->profile_key, $this->working_version, $this->revision));
    }

    /**
     * Keeps the saved revision and synchronizes its working source.
     */
    public function keepRevision(ProfileDraftRevision $revision): void
    {
        $source = $revision->script_source;
        $this->countWorkingChange($source);

        $this->revision = $revision->revision;
        $this->current_revision_id = $revision->id;
        $this->working_source = $source;
        $this->saveAndAssert();
        $this->setRelation('currentRevision', $revision);
        $this->raise(new ProfileDraftChanged($this->profile_key, $this->working_version, $this->revision));

    }

    // ----------[ Getters ]----------

    /**
     * The change moved onto the working text, past the edits saved since the version it was made on; a change that
     * meets one of those edits, or is too far behind, is refused.
     *
     * @throws ProfileDraftRefused
     */
    public function rebase(DraftReplacement $change): DraftReplacement
    {
        $this->assertWithinReach($change);
        $source = $this->workingSource()->text;

        if ($this->hasWorkingVersion($change)) {
            $change->assertMatches($source);

            return $change;
        }

        $edits = $this->editsSince($change);

        return self::rebaseOver($change, $source, $edits);
    }

    /**
     * The edits after this version, oldest first, at most this many.
     *
     * @return Collection<int, ProfileDraftEdit>
     */
    public function editsAfter(int $version, int $limit): Collection
    {
        return $this->edits()->afterVersion($this, $version)->limit($limit)->get();
    }

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProfileDraftResource
    {
        return ProfileDraftResource::from($this);
    }

    public function workingSource(): ScriptSource
    {
        return $this->working_source ?? $this->sourceAt($this->revision);
    }

    public function sourceAt(int $expected): ScriptSource
    {
        $this->assertAtRevision($expected);

        $revision = $this->currentRevision;

        if ($revision === null) {
            return ScriptSource::none();
        }

        return $revision->script_source;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<ProfileDraftRevision, $this>
     */
    public function currentRevision(): BelongsTo
    {
        return $this->belongsTo(ProfileDraftRevision::class, 'current_revision_id');
    }

    // ----------[ Asserts ]----------

    private function assertSettingsVersion(int $version): void
    {
        if ($this->hasChangedSettingsVersion($version)) {
            throw ProfileDraftRefused::settingsChanged();
        }
    }

    /**
     * @phpstan-assert ProfileSettingsData $this->settings_draft
     */
    private function assertStagedSettings(int $activeRevision): void
    {
        if ($this->settings_draft === null) {
            throw ProfileDraftRefused::emptySettings();
        }

        if ($this->hasDifferentBaseRevision($activeRevision)) {
            throw ProfileDraftRefused::settingsChanged();
        }
    }

    /**
     * Refuses a draft read against a revision it has moved past.
     *
     * @throws ProfileDraftRefused
     */
    public function assertWorkingVersion(int $expected): void
    {
        if ($this->hasChangedWorkingVersion($expected)) {
            throw ProfileDraftRefused::changedText();
        }
    }

    private function assertAtRevision(int $expected): void
    {
        if ($this->hasChangedDraftRevision($expected)) {
            throw ProfileDraftRefused::stale($this->profile_key, $expected, $this->revision);
        }
    }

    /**
     * Refuses a change made on a version this draft never had, or one too many edits behind.
     *
     * @throws ProfileDraftRefused
     */
    private function assertWithinReach(DraftReplacement $change): void
    {
        $pending = $this->working_version - $change->version;

        if ($this->hasInvalidEditRange($change, $pending)) {
            throw ProfileDraftRefused::changedText();
        }
    }

    /** @param list<int> $versions */
    private function assertEditsConsecutive(array $versions, int $previous): void
    {
        if ($this->hasMissingEditVersions($versions, $previous)) {
            throw ProfileDraftRefused::changedText();
        }
    }

    private static function assertLinesDoNotOverlap(DraftLineReader $incoming, DraftLineReader $committed): void
    {
        if (! $incoming->isBefore($committed)) {
            throw ProfileDraftRefused::changedText();
        }
    }

    // ----------[ Internals ]----------

    /**
     * The edits saved since the change's version, in order; a gap among them is refused.
     *
     * @return list<DraftReplacement>
     *
     * @throws ProfileDraftRefused
     */
    private function editsSince(DraftReplacement $change): array
    {
        $found = $this->editsAfter($change->version, self::EDIT_LIMIT);
        $versions = [...$found->map(fn (ProfileDraftEdit $edit) => $edit->version)];

        $this->assertEditsConsecutive($versions, $change->version);

        return [...$found->map(fn (ProfileDraftEdit $edit) => $edit->replacement)];
    }

    /**
     * The change moved past each edit in turn, from the text before the first of them.
     *
     * @param  list<DraftReplacement>  $edits
     *
     * @throws ProfileDraftRefused
     */
    private static function rebaseOver(DraftReplacement $change, string $source, array $edits): DraftReplacement
    {
        foreach (array_reverse($edits) as $edit) {
            $length = strlen($edit->after);
            $source = substr_replace($source, $edit->before, $edit->start, $length);
        }

        $rebased = $change;

        foreach ($edits as $edit) {
            $rebased->assertMatches($source);
            $incoming = DraftLineReader::touchedBy($source, $rebased);
            $committed = DraftLineReader::touchedBy($source, $edit);

            if ($committed->isBefore($incoming)) {
                $rebased = $rebased->shiftedBy(strlen($edit->after) - strlen($edit->before));
            } else {
                self::assertLinesDoNotOverlap($incoming, $committed);
            }

            $length = strlen($edit->before);
            $source = substr_replace($source, $edit->after, $edit->start, $length);
        }

        $rebased->assertMatches($source);

        return $rebased;
    }

    private function setEmptyDraft(StartProfileKey $profile): void
    {
        $this->profile_key = $profile;
        $this->revision = 0;
        $this->working_version = 0;
        $this->settings_version = 0;
        $this->base_active_revision = null;
        $this->settings_draft = null;
        // A draft never saved has no revision yet, so its source is read as none without a query.
        $this->setRelation('currentRevision', null);
    }

    private function countWorkingChange(ScriptSource $source): void
    {
        $working = $this->workingSource();

        if ($this->hasChangedScript($source, $working)) {
            $this->working_version++;
        }
    }

    // ----------[ Queries ]----------

    /**
     * An empty draft of the profile at revision 0, unsaved, for a profile nobody saved a draft of yet.
     */
    public static function emptyFor(StartProfileKey $profile): self
    {
        $draft = new self();
        $draft->setEmptyDraft($profile);

        return $draft;
    }

    // ----------[ Scopes ]----------

    /**
     * The profile's draft.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function ofProfile(Builder $query, StartProfileKey $profile): void
    {
        $query->where('profile_key', $profile->key);
    }

    /**
     * The drafts of the profiles.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $profiles
     */
    #[Scope, ResolverNarrowing]
    protected function ofProfiles(Builder $query, array $profiles): void
    {
        $query->whereIn('profile_key', $profiles);
    }

    /**
     * The drafts in the order of their profile key.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function inProfileOrder(Builder $query): void
    {
        $query->orderBy('profile_key');
    }

    /**
     * The edits of the record.
     *
     * @return HasMany<ProfileDraftEdit, $this>
     */
    public function edits(): HasMany
    {
        return $this->hasMany(ProfileDraftEdit::class, 'draft_id');
    }

    /**
     * The revisions of the record.
     *
     * @return HasMany<ProfileDraftRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(ProfileDraftRevision::class, 'profile_key');
    }

    private function hasWorkingVersion(DraftReplacement $change): bool
    {
        return $change->version === $this->working_version;
    }

    private function hasChangedSettingsVersion(int $version): bool
    {
        return $this->settings_version !== $version;
    }

    private function hasDifferentBaseRevision(int $activeRevision): bool
    {
        return $this->base_active_revision !== $activeRevision;
    }

    private function hasChangedWorkingVersion(int $expected): bool
    {
        return $this->working_version !== $expected;
    }

    private function hasChangedDraftRevision(int $expected): bool
    {
        return $expected !== $this->revision;
    }

    private function hasChangedScript(
        ScriptSource $source,
        ScriptSource $working,
    ): bool {
        return $source->toArray() !== $working->toArray();
    }

    private function hasInvalidEditRange(DraftReplacement $change, int $pending): bool
    {
        return $change->version < 0 || $pending < 0 || $pending > self::EDIT_LIMIT;
    }

    /** @param  array<array-key, mixed>  $versions */
    private function hasMissingEditVersions(array $versions, int $previous): bool
    {
        return $versions !== range($previous + 1, $this->working_version);
    }
}
