<?php

declare(strict_types=1);

namespace App\Profiles\Repositories;

use App\Profiles\Data\ProfileSnapshot;
use App\Profiles\Dtos\ProfileScript;
use App\Profiles\Models\Profile;
use App\Profiles\Models\ProfileRevision;
use App\Profiles\ProfileKey;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Profiles\ProfileRevisionResolver;
use App\Resolvers\Profiles\Scopes\CurrentProfileRevisionScope;
use App\Resolvers\Profiles\Scopes\NumberedProfileRevisionScope;
use App\Resolvers\Profiles\Scopes\ProfileKeyScope;
use App\Scripts\Contracts\ProfileScriptReader;
use App\Sessions\Contracts\ProfileRepository as ProfileRepositoryContract;
use App\Sessions\Exceptions\ProfileRetired;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Reads profiles from their stored revisions: the current revision of a profile that is not retired.
 */
final readonly class ProfileRepository implements ProfileRepositoryContract, ProfileScriptReader
{
    public function __construct(
        #[Resolver]
        private ProfileRevisionResolver $profileRevisionResolver,
        #[Resolver]
        private ProfileResolver $profileResolver,
    ) {}

    public function snapshotFor(ProfileKey $key): ProfileSnapshot
    {
        $profileRevision = $this->profileRevisionResolver->withScope(new CurrentProfileRevisionScope($this->admitted($key)))
            ->one()
            ->resolve();

        return $profileRevision->snapshot($key);
    }

    public function snapshotAt(ProfileKey $key, int $revision): ProfileSnapshot
    {
        $profileRevision = $this->revisionAt($key, $revision);

        return $profileRevision->snapshot($key);
    }

    public function scriptAt(ProfileKey $key, int $revision): ProfileScript
    {
        return $this->revisionAt($key, $revision)->script;
    }

    public function admittedPin(ProfileKey $key, int $revision): ProfileSnapshot
    {
        $profile = $this->admitted($key);

        $profileRevision = $this->profileRevisionResolver->withScope(new NumberedProfileRevisionScope($profile, $revision))
            ->one()
            ->resolve();

        return $profileRevision->snapshot($key);
    }

    public function has(ProfileKey $key): bool
    {
        return $this->profileResolver->hasCurrent($key)->resolve();
    }

    /**
     * One numbered revision of a profile, retired or not.
     */
    private function revisionAt(ProfileKey $key, int $revision): ProfileRevision
    {
        $profile = $this->profileResolver->withScope(new ProfileKeyScope($key))->one()->resolve();

        $numbered = new NumberedProfileRevisionScope($profile, $revision);

        return $this->profileRevisionResolver->withScope($numbered)->one()->resolve();
    }

    /**
     * @throws ProfileRetired
     */
    private function admitted(ProfileKey $key): Profile
    {
        $profile = $this->profileResolver->withScope(new ProfileKeyScope($key))->one()->resolve();

        if ($profile->isRetired()) {
            throw ProfileRetired::for($key);
        }

        return $profile;
    }
}
