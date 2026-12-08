<?php

declare(strict_types=1);

namespace Domain\Profiles\Models;

use App\Mcp\Concerns\Linkable;
use App\Models\Support\Casts\StringValueCast;
use App\Models\Support\JournalModel;
use App\Sessions\Support\StartProfileKey;
use App\Support\Values\Contracts\StringValue;
use Carbon\CarbonImmutable;
use Domain\Profiles\Events\ProfileRevisionRevoked;
use Domain\Profiles\Resources\ProfileRevisionRetirementResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The exact retirement of one profile revision: sessions started from it are refused new turns, while sessions of an
 * older revision that was never retired go on.
 *
 * @property string $id
 * @property StringValue $profile_key
 * @property int $profile_revision
 * @property CarbonImmutable $retired_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read mixed $record_metadata
 *
 * @mixin \Eloquent
 */
#[Table('profile_revision_retirements')]
final class ProfileRevisionRetirement extends JournalModel
{
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'profile_key' => StringValueCast::class.':'.StartProfileKey::class,
            'profile_revision' => 'integer',
            'retired_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Retires the revision and raises its revocation. The caller has asked, under the profile's lock, that the revision
     * was not retired yet.
     */
    public static function create(Profile $profile, ProfileRevision $revision, CarbonImmutable $retiredAt): void
    {
        $key = $profile->key;
        $retirement = new self();
        $retirement->profile_key = $key;
        $retirement->profile_revision = $revision->revision;
        $retirement->retired_at = $retiredAt;

        $retirement->saveAndAssert();

        $retirement->raise(new ProfileRevisionRevoked($key, $revision->revision, $revision->id));
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProfileRevisionRetirementResource
    {
        return ProfileRevisionRetirementResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * The retirement of the profile's revision.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRevisionNumber(Builder $query, int $revision): void
    {
        $query->where('profile_revision', $revision);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRevision(Builder $query, StartProfileKey $key, int $revision): void
    {
        $query->where('profile_key', $key->key)->where('profile_revision', $revision);
    }
}
