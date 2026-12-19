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
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\ProfileRequirementData;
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
     * Why the agent's profile refuses it a journal subagent; none when it allows one, or the agent has no profile.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function journalDispatchRefusal(string $actorId): Option
    {
        return Profile::query()
            ->forAgent($actorId)
            ->option()
            ->flatMap(static fn (Profile $profile): Option => $profile->journalDispatchRefusal());
    }

    /**
     * Whether the profile of the actor's agent lets it write anywhere and run commands, as using Docker takes; an agent
     * without a profile may not.
     */
    public function allowsDocker(string $actorId): bool
    {
        return Profile::query()->forAgent($actorId)->option()
            ->filter(static fn (Profile $profile): bool => $profile->access->allowsDocker())
            ->isDefined();
    }

    /**
     * The record lockedOffered() finds; refused as not found when there is none.
     */
    public function lockedOfferedOrFail(string $id): ProfileResource
    {
        return Profile::query()->offered()->whereKey($id)->lockForUpdate()->firstOrFail()->asResource();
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
     * @param  AccountProvider  $program
     * @param  string  $model
     * @param  string  $brief
     * @param  string|Optional  $effort
     * @param  bool  $isMainAgent
     * @param  ProfileAccessData|Optional  $access
     * @param  list<ProfileRequirementData>|Optional  $requirements
     * @param  list<string>|Optional  $excludedInstructions
     * @return ProfileResource
     */
    public function createHidden(
        string $key,
        string $name,
        AccountProvider $program,
        string $model,
        string $brief,
        string|Optional $effort = new Optional(),
        bool $isMainAgent = false,
        ProfileAccessData|Optional $access = new Optional(),
        array|Optional $requirements = new Optional(),
        array|Optional $excludedInstructions = new Optional(),
    ): ProfileResource {
        $data = CreateProfileData::new(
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
}
