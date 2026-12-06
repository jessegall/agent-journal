<?php

declare(strict_types=1);

namespace App\Profiles\Models;

use App\Accounts\Events\ProfileRevisionRevoked;
use App\Mcp\Concerns\Linkable;
use App\Profiles\ProfileKey;
use App\Profiles\Resources\ProfileRevisionRetirementResource;
use App\Support\Eloquent\Casts\StringValueCast;
use App\Support\Eloquent\Concerns\InsertsAbsentRecords;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The exact retirement of one profile revision: sessions started from it are refused new turns, while sessions of an
 * older revision that was never retired go on.
 *
 * @property string $id
 * @property ProfileKey $profile_key
 * @property int $profile_revision
 * @property CarbonImmutable $retired_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('profile_revision_retirements')]
final class ProfileRevisionRetirement extends JournalModel
{
    use InsertsAbsentRecords;
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'profile_key' => StringValueCast::class.':'.ProfileKey::class,
            'profile_revision' => 'integer',
            'retired_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Retires the revision once and raises its revocation; retiring it again changes and raises nothing.
     */
    public static function create(ProfileKey $key, ProfileRevision $revision, CarbonImmutable $retiredAt): void
    {
        $retirement = new self();
        $retirement->profile_key = $key;
        $retirement->profile_revision = $revision->revision;
        $retirement->retired_at = $retiredAt;

        if ($retirement->insertIfAbsent()) {
            $retirement->raise(new ProfileRevisionRevoked($key, $revision->revision, $revision->id));
        }
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProfileRevisionRetirementResource
    {
        return ProfileRevisionRetirementResource::from($this);
    }

    // ----------[ Queries ]----------

    /**
     * Whether this revision of the profile was retired.
     */
    public static function isRetired(ProfileKey $key, int $revision): bool
    {
        return self::query()->ofRevision($key, $revision)->exists();
    }

    // ----------[ Scopes ]----------

    /**
     * The retirement of the profile's revision.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRevision(Builder $query, ProfileKey $key, int $revision): void
    {
        $query->where('profile_key', $key->key)->where('profile_revision', $revision);
    }
}
