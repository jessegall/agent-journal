<?php

declare(strict_types=1);

namespace App\Profiles\Models;

use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Data\ProfileSettingsData;
use App\Profiles\Dtos\DraftReplacement;
use App\Profiles\Events\ProfileDraftChanged;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Resources\ProfileDraftResource;
use App\Records\Contracts\ReadableModel;
use App\Scripts\Data\ScriptSource;
use App\Support\Eloquent\Concerns\InsertsAbsentRecords;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property string $id
 * @property string $profile_key
 * @property int $revision
 * @property int $working_version
 * @property int $settings_version
 * @property int|null $base_active_revision
 * @property ProfileSettingsData|null $settings_draft
 * @property ScriptSource|null $working_source
 * @property string|null $current_revision_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read ProfileDraftRevision|null $currentRevision
 *
 * @mixin \Eloquent
 */
final class ProfileDraft extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use InsertsAbsentRecords;
    use Linkable;

    protected function casts(): array
    {
        return [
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
     * The profile's draft, or an empty one at revision 0 when nobody saved one yet.
     */
    public static function createForProfile(ProfileKey $profile): self
    {
        $existing = self::findOfProfile($profile);

        if ($existing !== null) {
            return $existing;
        }

        $draft = new self();
        $draft->setEmptyDraft($profile);

        return $draft;
    }

    /**
     * @param  list<string>  $profiles
     * @return array<string, self>
     */
    public static function createForProfiles(array $profiles): array
    {
        if ($profiles === []) {
            return [];
        }

        sort($profiles);

        foreach ($profiles as $profile) {
            $draft = new self();

            $draft->setRawAttributes(['id' => (string) Str::ulid(), 'profile_key' => $profile]);

            $draft->insertIfAbsent();
        }

        return self::findLockedOfProfiles($profiles);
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

    // ----------[ Transformers ]----------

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
        if ($this->settings_version !== $version) {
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

        if ($this->base_active_revision !== $activeRevision) {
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
        if ($this->working_version !== $expected) {
            throw ProfileDraftRefused::changedText();
        }
    }

    private function assertAtRevision(int $expected): void
    {
        if ($expected !== $this->revision) {
            throw ProfileDraftRefused::stale(ProfileKey::fromString($this->profile_key), $expected, $this->revision);
        }
    }

    // ----------[ Internals ]----------

    private function setEmptyDraft(ProfileKey $profile): void
    {
        $this->profile_key = $profile->key;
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

        if ($source->toArray() !== $working->toArray()) {
            $this->working_version++;
        }
    }

    // ----------[ Queries ]----------

    /**
     * The profile's draft with its current revision; none before the first.
     */
    public static function findOfProfile(ProfileKey $profile): self|null
    {
        return self::query()->with('currentRevision')->ofProfile($profile)->first();
    }

    public static function findLockedForProfile(ProfileKey $profile): self
    {
        return self::createForProfiles([$profile->key])[$profile->key];
    }

    /**
     * The drafts of these profiles with their current revisions, locked, by profile key.
     *
     * @param  list<string>  $profiles
     * @return array<string, self>
     */
    public static function findLockedOfProfiles(array $profiles): array
    {
        return self::query()
            ->ofProfiles($profiles)
            ->inProfileOrder()
            ->lockForUpdate()
            ->with('currentRevision')
            ->get()
            ->keyBy('profile_key')
            ->all();
    }

    // ----------[ Scopes ]----------

    /**
     * The profile's draft.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofProfile(Builder $query, ProfileKey $profile): void
    {
        $query->where('profile_key', $profile->key);
    }

    /**
     * The drafts of the profiles.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $profiles
     */
    #[Scope]
    protected function ofProfiles(Builder $query, array $profiles): void
    {
        $query->whereIn('profile_key', $profiles);
    }

    /**
     * The drafts in the order of their profile key.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inProfileOrder(Builder $query): void
    {
        $query->orderBy('profile_key');
    }
}
