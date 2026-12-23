<?php

declare(strict_types=1);

namespace Domain\Profiles\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\Option;
use Domain\Profiles;
use Domain\Profiles\Data\AddressRequestData;
use Domain\Profiles\ProfileFilters;
use Illuminate\Container\Attributes\Bind;

/**
 * The profiles users can choose, as other domains reach them. A hidden profile is never among them.
 *
 * @extends ResourceApi<ProfileContract, ProfileFilters>
 */
#[Bind(Profiles\ProfilesApi::class)]
interface ProfilesApi extends ResourceApi
{
    /**
     * Why the agent's profile refuses it a journal subagent; none when it allows one, or the agent has no profile.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function journalDispatchRefusal(string $actorId): Option;

    /**
     * What the agent's profile allows of the grant with the key, for use with the journal tool; empty when it allows none,
     * refuses the tool, or the agent has no profile.
     *
     * @param  string  $actorId
     * @param  string  $key
     * @param  string  $journalTool
     * @return list<string>
     */
    public function grantedValues(string $actorId, string $key, string $journalTool): array;

    /**
     * The requests for addresses as the viewer sees them, by their id; one that is gone is left out.
     *
     * @param  Actor  $viewer
     * @param  list<string>  $requestIds
     * @return array<string, AddressRequestData>
     */
    public function addressRequestsFor(Actor $viewer, array $requestIds): array;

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
