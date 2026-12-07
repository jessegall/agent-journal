<?php

declare(strict_types=1);

namespace Domain\Profiles\Repositories;

use App\Profiles\Data\ProfileSnapshot;
use Domain\Scripts\Data\CompiledSource;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ProfileRevision;
use App\Profiles\ProfileKey;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Profiles\Resolvers\Scopes\ProfileKeyScope;
use Domain\Profiles\Contracts\ProfileScripts;
use App\Sessions\Contracts\ProfileRepository as ProfileRepositoryContract;
use App\Sessions\Exceptions\ProfileRetired;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Reads profiles from their stored revisions: the current revision of a profile that is not retired.
 */
final readonly class ProfileRepository implements ProfileRepositoryContract, ProfileScripts
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProfileResolver $profile,

    ) {}

    public function snapshotFor(ProfileKey $key): ProfileSnapshot
    {
        $profile = $this->admitted($key);
        $profile->assertHasRevision();
        $profileRevision = $profile->currentRevision;

        return $profileRevision->snapshot($key);
    }

    public function snapshotAt(ProfileKey $key, int $revision): ProfileSnapshot
    {
        $profileRevision = $this->revisionAt($key, $revision);

        return $profileRevision->snapshot($key);
    }

    public function scriptAt(ProfileKey $key, int $revision): CompiledSource
    {
        return $this->revisionAt($key, $revision)->script;
    }

    public function admittedPin(ProfileKey $key, int $revision): ProfileSnapshot
    {
        $profile = $this->admitted($key);

        $profileRevision = $profile->revisions()->atRevision($revision)->firstOrFail();

        return $profileRevision->snapshot($key);
    }

    public function has(ProfileKey $key): bool
    {
        return $this->profile->hasCurrent($key)->resolve();
    }

    /**
     * One numbered revision of a profile, retired or not.
     */
    private function revisionAt(ProfileKey $key, int $revision): ProfileRevision
    {
        $profile = $this->profile->withScope(new ProfileKeyScope($key))->one()->resolve();

        return $profile->revisions()->atRevision($revision)->firstOrFail();
    }

    /**
     * @throws ProfileRetired
     */
    private function admitted(ProfileKey $key): Profile
    {
        $profile = $this->profile->withScope(new ProfileKeyScope($key))->one()->resolve();

        if ($profile->isRetired()) {
            throw ProfileRetired::for($key);
        }

        return $profile;
    }
}
