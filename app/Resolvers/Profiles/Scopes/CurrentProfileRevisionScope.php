<?php

declare(strict_types=1);

namespace App\Resolvers\Profiles\Scopes;

use App\Profiles\Data\ProfileKey;
use App\Profiles\Exceptions\ProfileMissing;
use App\Profiles\Models\Profile;
use App\Profiles\Models\ProfileRevision;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\RefusingScope;
use Exception;
use Illuminate\Database\Eloquent\Model;

/**
 * The revision a profile holds now.
 *
 * @implements RefusingScope<ProfileRevision>
 */
final readonly class CurrentProfileRevisionScope implements RefusingScope
{
    public function __construct(private Profile $profile) {}

    public function accepts(Model $model): bool
    {
        return $model instanceof ProfileRevision;
    }

    /**
     * @param  JournalBuilder<ProfileRevision>  $query
     */
    public function apply(JournalBuilder $query): void
    {
        $query->ofProfile($this->profile)->whereKey($this->profile->current_revision_id);
    }

    public function missing(): Exception
    {
        return ProfileMissing::for(ProfileKey::fromString($this->profile->key));
    }
}
