<?php

declare(strict_types=1);

namespace App\Profiles\Repositories;

use App\Profiles\Data\ProfileKey;
use App\Profiles\Data\ProfileSnapshot;
use App\Profiles\Dtos\ProfileScript;
use App\Profiles\Models\Profile;
use App\Profiles\Models\ProfileRevision;
use App\Scripts\Contracts\ProfileScripts;
use App\Sessions\Contracts\ProfileRepository as ProfileRepositoryContract;
use App\Sessions\Exceptions\ProfileRetired;

/**
 * Reads profiles from their stored revisions: the current revision of a profile that is not retired.
 */
final readonly class ProfileRepository implements ProfileRepositoryContract, ProfileScripts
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
