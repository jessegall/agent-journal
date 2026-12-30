<?php

declare(strict_types=1);

namespace Domain\Profiles\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Domain\Profiles;
use Domain\Profiles\Data\DriverChoiceData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\ProfileRequirementData;
use Domain\Profiles\ProfileFilters;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The profiles users can choose, as other domains reach them. A hidden profile is never among them.
 *
 * @extends ResourceApi<ProfileContract, ProfileFilters>
 *
 * @phpstan-type NewProfileValues array{
 *     name: string,
 *     driver: AccountProvider|string,
 *     model: string,
 *     brief: string|null,
 *     effort?: string,
 *     isMainAgent?: bool,
 *     access?: ProfileAccessData|array<string, mixed>,
 *     requirements?: list<ProfileRequirementData|array{name: string, command: string}>,
 *     excludedInstructions?: list<string>,
 *     toolkitImageId?: string|null,
 *     choices?: list<DriverChoiceData|array{driver: string, model: string, effort: string}>,
 *     description?: string|null,
 *     skillIds?: list<string>,
 * }
 * @phpstan-type ProfileChanges array{
 *     name?: string,
 *     driver?: AccountProvider|string,
 *     model?: string,
 *     effort?: string,
 *     brief?: string|null,
 *     access?: ProfileAccessData|array<string, mixed>,
 *     requirements?: list<ProfileRequirementData|array{name: string, command: string}>,
 *     excludedInstructions?: list<string>,
 *     toolkitImageId?: string|null,
 *     choices?: list<DriverChoiceData|array{driver: string, model: string, effort: string}>,
 *     description?: string|null,
 *     skillIds?: list<string>,
 * }
 */
#[Scoped]
#[Bind(Profiles\ProfilesApi::class)]
interface ProfilesApi extends ResourceApi
{
    /**
     * Creates a profile of the actor who works now; the addresses in it that a user did not allow yet are requested.
     * A value that does not hold is refused at its key.
     *
     * @param  NewProfileValues  $values
     * @return ProfileContract
     */
    public function create(array $values): ProfileContract;

    /**
     * Changes what is given of the profile, and leaves the rest.
     *
     * @param  string  $profileId
     * @param  ProfileChanges  $values
     * @return ProfileContract
     */
    public function update(string $profileId, array $values): ProfileContract;

    /**
     * Deletes the profile.
     */
    public function delete(string $profileId): void;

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

    /**
     * Has the shipped profiles written again, for a domain whose shipped profiles changed.
     */
    public function refreshShipped(): void;
}
