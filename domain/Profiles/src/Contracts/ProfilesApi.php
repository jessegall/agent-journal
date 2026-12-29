<?php

declare(strict_types=1);

namespace Domain\Profiles\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Domain\Profiles;
use Domain\Profiles\ProfileFilters;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The profiles users can choose, as other domains reach them. A hidden profile is never among them.
 *
 * @extends ResourceApi<ProfileContract, ProfileFilters>
 */
#[Scoped]
#[Bind(Profiles\ProfilesApi::class)]
interface ProfilesApi extends ResourceApi
{
    /**
     * Creates a profile of the actor who works now, with what the calling domain describes; the addresses in it that a user
     * did not allow yet are requested.
     *
     * @param  NewProfile  $profile
     * @param  AccountProvider  $driver  the driver its agents run
     * @param  string  $model
     * @param  string  $effort
     * @return ProfileContract
     */
    public function create(
        NewProfile $profile,
        AccountProvider $driver,
        string $model,
        string $effort,
    ): ProfileContract;

    /**
     * Puts the agent on the profile, in place of the one it had; refused for a hidden profile.
     */
    public function addAgent(string $profileId, string $actorId): void;

    /**
     * Puts an agent a part of the journal brings on that part's hidden profile, made or brought up to what it says now.
     */
    public function addHiddenAgent(
        string $actorId,
        HiddenProfile $profile,
        AccountProvider $driver,
        string $model,
        string $effort,
    ): void;
}
