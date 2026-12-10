<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\RevokeProfiles;

use App\Deprecated\Sessions\Exceptions\ProfileMissing;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Time\Contracts\ServerClock;
use Domain\Profiles\Commands\Support\ProfileCommandHandler;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resolvers\ProfileResolver;
use Illuminate\Support\Collection;

/**
 * Retires each profile under its lock and its current revision exactly, in one transaction: sessions started from that
 * revision are refused new turns, and the revocation is raised once it commits.
 *
 * @deprecated
 */
final readonly class RevokeProfilesHandler extends ProfileCommandHandler
{
    /**
     * @param  ProfileResolver<Collection<int, Profile>>  $profiles
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock]
        private ProfileResolver $profiles,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,

    ) {}

    /**
     * @throws ProfileMissing
     */
    public function handle(RevokeProfilesCommand $command): int
    {
        $keys = $command->keys;

        $profiles = $this->profiles->withKeys($command->keys)->inKeyOrder()->resolve();

        $this->assertEveryKeyFound($keys, $profiles);

        foreach ($profiles as $profile) {
            $this->retire($profile);
        }

        return count($keys);
    }

    /**
     * Retires the profile and records the retirement of its current revision once.
     */
    private function retire(Profile $profile): void
    {
        $profile->assertHasRevision();

        $revision = $profile->currentRevision;

        $profile->retire();

        if (! $profile->hasRetired($revision)) {
            $profile->createProfileRevisionRetirement($revision, $this->clock->now());
        }
    }

    /**
     * Refuses the first key no profile has.
     *
     * @param  list<StartProfileKey>  $keys
     * @param  Collection<int, Profile>  $profiles
     *
     * @throws ProfileMissing
     */
    private function assertEveryKeyFound(array $keys, Collection $profiles): void
    {
        $found = $profiles->map(static fn (Profile $profile) => (string) $profile->key)->values()->all();

        foreach ($keys as $key) {
            if (! $this->isFound($key, $found)) {
                throw ProfileMissing::for($key);
            }
        }
    }

    /**
     * @param  list<string>  $found
     */
    private function isFound(StartProfileKey $key, array $found): bool
    {
        return in_array((string) $key, $found, true);
    }
}
