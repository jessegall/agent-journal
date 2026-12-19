<?php

declare(strict_types=1);

namespace Domain\Profiles\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\Option;
use Domain\Profiles\ProfileFilters;
use Domain\Profiles\ProfilesApi;
use Illuminate\Container\Attributes\Bind;

/**
 * The profiles users can choose, as other domains reach them. A hidden profile is never among them.
 *
 * @extends ResourceApi<ProfileContract, ProfileFilters>
 */
#[Bind(ProfilesApi::class)]
interface Profiles extends ResourceApi
{
    /**
     * Why the agent's profile refuses it a journal subagent; none when it allows one, or the agent has no profile.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function journalDispatchRefusal(string $actorId): Option;

    /**
     * Whether the agent's profile lets it write anywhere and run commands, as using Docker takes; an agent without a
     * profile may not.
     */
    public function allowsDocker(string $actorId): bool;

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
        AccountProvider $program,
        string $model,
        string $effort,
    ): void;
}
