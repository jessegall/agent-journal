<?php

declare(strict_types=1);

namespace App\Resolvers;

use App\Models\Profiles\Profile;
use App\Models\Profiles\ProfileRevision;
use App\Scripts\Contracts\ProfileScripts;
use App\Sessions\Contracts\ProfileResolver;
use App\Sessions\Exceptions\ProfileRetired;
use App\Values\ProfileKey;
use App\Values\ProfileScript;
use App\Values\ProfileSnapshot;

/**
 * Reads profiles from their stored revisions: the current revision of a profile that is not retired.
 */
final readonly class ProfileRecords implements ProfileResolver, ProfileScripts
{
    public function snapshotFor(ProfileKey $key): ProfileSnapshot
    {
        $profileRevision = ProfileRevision::findCurrentOf($this->admitted($key));

        return $profileRevision->snapshot($key);
    }

    public function snapshotAt(ProfileKey $key, int $revision): ProfileSnapshot
    {
        $profileRevision = ProfileRevision::findNumbered(Profile::findByKey($key), $revision);

        return $profileRevision->snapshot($key);
    }

    public function scriptAt(ProfileKey $key, int $revision): ProfileScript
    {
        return ProfileRevision::findNumbered(Profile::findByKey($key), $revision)->script;
    }

    public function admittedPin(ProfileKey $key, int $revision): ProfileSnapshot
    {
        $profileRevision = ProfileRevision::findNumbered($this->admitted($key), $revision);

        return $profileRevision->snapshot($key);
    }

    public function has(ProfileKey $key): bool
    {
        return Profile::hasCurrent($key);
    }

    public function supervisorProfiles(): array
    {
        return ProfileRevision::resolveCurrentSupervisorProfiles();
    }

    /**
     * @throws ProfileRetired
     */
    private function admitted(ProfileKey $key): Profile
    {
        $profile = Profile::findByKey($key);

        if ($profile->isRetired()) {
            throw ProfileRetired::for($key);
        }

        return $profile;
    }
}
