<?php

declare(strict_types=1);

namespace App\Profiles\Models;

use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Resources\ProfileDraftResource;
use App\Records\Contracts\ReadableModel;
use App\Scripts\Data\ScriptSource;
use App\Support\Eloquent\Concerns\InsertsAbsentRows;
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
    use InsertsAbsentRows;
    use Linkable;

    protected function casts(): array
    {
        return ['revision' => 'integer'];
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
        $draft->profile_key = $profile->key;
        $draft->revision = 0;
        // A draft never saved has no revision yet, so its source is read as none without a query.
        $draft->setRelation('currentRevision', null);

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

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProfileDraftResource
    {
        return ProfileDraftResource::from($this);
    }

    public function sourceAt(int $expected): ScriptSource
    {
        $this->assertAtRevision($expected);

        return $this->currentRevision->script_source ?? ScriptSource::none();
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

    /**
     * Refuses a draft read against a revision it has moved past.
     *
     * @throws ProfileDraftRefused
     */
    private function assertAtRevision(int $expected): void
    {
        if ($expected !== $this->revision) {
            throw ProfileDraftRefused::stale(ProfileKey::fromString($this->profile_key), $expected, $this->revision);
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
