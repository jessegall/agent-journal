<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\Option;
use Domain\Profiles\Commands\AddHiddenProfileAgent\AddHiddenProfileAgentCommand;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\CreateHiddenProfile\CreateHiddenProfileCommand;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\ProfileRequirementData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Optional;

/**
 * The reads and writes of the Profiles domain.
 */
final readonly class ProfilesApi implements DomainApi
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * The profile with the id, if there is one users can choose.
     *
     * @param  string  $id
     * @return Option<ProfileResource>
     */
    public function find(string $id): Option
    {
        return Profile::query()
            ->offered()
            ->whereKey($id)
            ->option()
            ->map(static fn (Profile $profile): ProfileResource => $profile->asResource());
    }

    /**
     * Returns the profile with the id, and fails when there is none users can choose.
     */
    public function findOrFail(string $id): ProfileResource
    {
        return Profile::query()->offered()->findOrFail($id)->asResource();
    }

    /**
     * The ids of the actors of the agents that work by the profile.
     *
     * @param  string  $profileId
     * @return list<string>
     */
    public function agentActorIdsOf(string $profileId): array
    {
        $profile = Profile::query()->findOrFail($profileId);

        return $profile->agentActorIds();
    }

    /**
     * The profile the journal ships as the default, if it is there.
     *
     * @return Option<ProfileResource>
     */
    public function shippedDefault(): Option
    {
        return Profile::query()
            ->offered()
            ->named(Profile::DEFAULT_NAME)
            ->option()
            ->map(static fn (Profile $profile): ProfileResource => $profile->asResource());
    }

    /**
     * Every profile users can choose, in the list's order.
     *
     * @return Collection<int, ProfileResource>
     */
    public function all(): Collection
    {
        return Profile::query()
            ->offered()
            ->mainAgentFirst()
            ->get()
            ->map(static fn (Profile $profile): ProfileResource => $profile->asResource());
    }

    /**
     * The profile the agent works by, if it has one.
     *
     * @param  string  $actorId
     * @return Option<ProfileResource>
     */
    public function forAgent(string $actorId): Option
    {
        return Profile::query()
            ->forAgent($actorId)
            ->option()
            ->map(static fn (Profile $profile): ProfileResource => $profile->asResource());
    }

    /**
     * The profile the agent works by when it is one users can choose; none for a hidden profile or no profile.
     *
     * @param  string  $actorId
     * @return Option<ProfileResource>
     */
    public function offeredForAgent(string $actorId): Option
    {
        return Profile::query()
            ->offered()
            ->forAgent($actorId)
            ->option()
            ->map(static fn (Profile $profile): ProfileResource => $profile->asResource());
    }

    /**
     * Whether the agent's profile lets it start journal subagents; an agent without a profile has no limits.
     */
    public function allowsJournalDispatch(string $actorId): bool
    {
        return Profile::query()->forAgent($actorId)->option()->flatMap(self::dispatchRefusalOf(...))->isEmpty();
    }

    /**
     * Refuses a journal subagent the agent's profile does not let it start; an agent without a profile has no limits.
     */
    public function requireJournalDispatch(string $actorId): void
    {
        $refusal = Profile::query()->forAgent($actorId)->option()->flatMap(self::dispatchRefusalOf(...));

        foreach ($refusal as $reason) {
            throw ProfileRefused::dispatch($reason);
        }
    }

    /**
     * The offered profile, locked until the caller's transaction ends; none for a hidden or missing one.
     *
     * @param  string  $id
     * @return Option<ProfileResource>
     */
    public function lockedOffered(string $id): Option
    {
        return Profile::query()
            ->offered()
            ->whereKey($id)
            ->lockForUpdate()
            ->option()
            ->map(static fn (Profile $profile): ProfileResource => $profile->asResource());
    }

    /**
     * The record lockedOffered() finds; refused as not found when there is none.
     */
    public function lockedOfferedOrFail(string $id): ProfileResource
    {
        return Profile::query()->offered()->whereKey($id)->lockForUpdate()->firstOrFail()->asResource();
    }

    /**
     * The names of the offered profiles among the ids, by id; a hidden or missing one is left out. A caller names at most
     * fifty.
     *
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    public function offeredByIds(array $ids): array
    {
        return Profile::query()->offered()->whereKey($ids)->pluck('name', 'id')->all();
    }

    // ----------[ Writes ]----------

    /**
     * Creates a profile for the actor and gives back its resource.
     *
     * @param  string  $name
     * @param  AccountProvider|string  $program  the program, or its key
     * @param  string  $model
     * @param  string  $brief
     * @param  string|Optional  $effort
     * @param  bool  $isMainAgent
     * @param  ProfileAccessData|array<string, mixed>|Optional  $access  the access, or its values
     * @param  list<ProfileRequirementData>|Optional  $requirements
     * @param  list<string>|Optional  $excludedInstructions
     * @return ProfileResource
     */
    public function create(
        string $name,
        AccountProvider|string $program,
        string $model,
        string $brief,
        string|Optional $effort = new Optional(),
        bool $isMainAgent = false,
        ProfileAccessData|array|Optional $access = new Optional(),
        array|Optional $requirements = new Optional(),
        array|Optional $excludedInstructions = new Optional(),
    ): ProfileResource {
        $data = CreateProfileData::of(
            $name,
            $program,
            $model,
            $brief,
            $effort,
            $isMainAgent,
            $access,
            $requirements,
            $excludedInstructions,
        );

        return $this->commands->dispatch(new CreateProfileCommand($data));
    }

    /**
     * Updates the profile and gives back its resource.
     *
     * @param  string  $profileId
     * @param  string|Optional  $name
     * @param  AccountProvider|string|Optional  $program  the program, or its key
     * @param  string|Optional  $model
     * @param  string|Optional  $effort
     * @param  string|Optional  $brief
     * @param  ProfileAccessData|array<string, mixed>|Optional  $access  the access, or its values
     * @param  list<ProfileRequirementData>|Optional  $requirements
     * @param  list<string>|Optional  $excludedInstructions
     * @return ProfileResource
     */
    public function update(
        string $profileId,
        string|Optional $name = new Optional(),
        AccountProvider|string|Optional $program = new Optional(),
        string|Optional $model = new Optional(),
        string|Optional $effort = new Optional(),
        string|Optional $brief = new Optional(),
        ProfileAccessData|array|Optional $access = new Optional(),
        array|Optional $requirements = new Optional(),
        array|Optional $excludedInstructions = new Optional(),
    ): ProfileResource {
        $data = UpdateProfileData::from(
            [
                'name' => $name,
                'program' => $program,
                'model' => $model,
                'effort' => $effort,
                'brief' => $brief,
                'access' => $access,
                'requirements' => $requirements,
                'excludedInstructions' => $excludedInstructions,
            ],
        );

        return $this->commands->dispatch(new UpdateProfileCommand($profileId, $data));
    }

    /**
     * Deletes the profile.
     */
    public function delete(string $profileId): void
    {
        $this->commands->dispatch(new DeleteProfileCommand($profileId));
    }

    /**
     * Puts the agent on the profile, in place of the one it had; refused for a hidden profile.
     */
    public function addAgent(string $profileId, string $actorId): void
    {
        $this->commands->dispatch(new AddProfileAgentCommand($profileId, $actorId));
    }

    /**
     * Creates the hidden profile of the key with these values, or brings the one it has up to them.
     *
     * @param  string  $key
     * @param  string  $name
     * @param  AccountProvider|string  $program  the program, or its key
     * @param  string  $model
     * @param  string  $brief
     * @param  string|Optional  $effort
     * @param  bool  $isMainAgent
     * @param  ProfileAccessData|array<string, mixed>|Optional  $access  the access, or its values
     * @param  list<ProfileRequirementData>|Optional  $requirements
     * @param  list<string>|Optional  $excludedInstructions
     * @return ProfileResource
     */
    public function createHidden(
        string $key,
        string $name,
        AccountProvider|string $program,
        string $model,
        string $brief,
        string|Optional $effort = new Optional(),
        bool $isMainAgent = false,
        ProfileAccessData|array|Optional $access = new Optional(),
        array|Optional $requirements = new Optional(),
        array|Optional $excludedInstructions = new Optional(),
    ): ProfileResource {
        $data = CreateProfileData::of(
            $name,
            $program,
            $model,
            $brief,
            $effort,
            $isMainAgent,
            $access,
            $requirements,
            $excludedInstructions,
        );

        return $this->commands->dispatch(new CreateHiddenProfileCommand($key, $data));
    }

    /**
     * Puts an agent a part of the journal brings on that part's hidden profile of the key.
     */
    public function addHiddenAgent(string $key, string $actorId): void
    {
        $this->commands->dispatch(new AddHiddenProfileAgentCommand($key, $actorId));
    }

    /**
     * Why the profile refuses its agents a journal subagent; none when it allows one.
     *
     * @param  Profile  $profile
     * @return Option<string>
     */
    private static function dispatchRefusalOf(Profile $profile): Option
    {
        return $profile->access->dispatchRefusal(false);
    }
}
