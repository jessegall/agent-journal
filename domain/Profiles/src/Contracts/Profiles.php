<?php

declare(strict_types=1);

namespace Domain\Profiles\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\Option;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\ProfileRequirementData;
use Domain\Profiles\ProfileFilters;
use Domain\Profiles\ProfilesApi;
use Illuminate\Container\Attributes\Bind;
use Spatie\LaravelData\Optional;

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
     * Puts an agent a part of the journal brings on that part's hidden profile, made or brought up to these values.
     *
     * @param  string  $key  the name the part gives its hidden profile
     * @param  string  $actorId
     * @param  string  $name
     * @param  AccountProvider  $program
     * @param  string  $model
     * @param  string  $brief
     * @param  string|Optional  $effort
     * @param  bool  $isMainAgent
     * @param  ProfileAccessData|Optional  $access
     * @param  list<ProfileRequirementData>|Optional  $requirements
     * @param  list<string>|Optional  $excludedInstructions
     */
    public function addHiddenAgent(
        string $key,
        string $actorId,
        string $name,
        AccountProvider $program,
        string $model,
        string $brief,
        string|Optional $effort = new Optional(),
        bool $isMainAgent = false,
        ProfileAccessData|Optional $access = new Optional(),
        array|Optional $requirements = new Optional(),
        array|Optional $excludedInstructions = new Optional(),
    ): void;
}
