<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\CreateHiddenProfile\CreateHiddenProfileCommand;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;
use Illuminate\Database\Eloquent\Collection;
use PhpOption\Option;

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
     * @return Option<Profile>
     */
    public function find(string $id): Option
    {
        return Profile::query()->offered()->whereKey($id)->option();
    }

    /**
     * Returns the profile with the id, and fails when there is none users can choose.
     */
    public function findOrFail(string $id): Profile
    {
        return Profile::query()->offered()->findOrFail($id);
    }

    /**
     * The profile the journal ships as the default, if it is there.
     *
     * @return Option<Profile>
     */
    public function shippedDefault(): Option
    {
        return Profile::query()->offered()->named(Profile::DEFAULT_NAME)->option();
    }

    /**
     * Every profile users can choose, in the list's order.
     *
     * @return Collection<int, Profile>
     */
    public function all(): Collection
    {
        return Profile::query()->offered()->mainAgentFirst()->newestNumberFirst()->get();
    }

    /**
     * The profile the agent works by, if it has one.
     *
     * @param  string  $actorId
     * @return Option<Profile>
     */
    public function ofAgent(string $actorId): Option
    {
        return Profile::query()->ofAgent($actorId)->option();
    }

    // ----------[ Writes ]----------

    /**
     * Creates a profile for the actor and gives back its resource.
     */
    public function create(CreateProfileData $data): ProfileResource
    {
        return $this->commands->dispatch(new CreateProfileCommand($data));
    }

    /**
     * Updates the profile and gives back its resource.
     */
    public function update(string $profileId, UpdateProfileData $data): ProfileResource
    {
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
     * Puts the agent on the profile, in place of the one it had.
     */
    public function addAgent(string $profileId, string $actorId): void
    {
        $this->commands->dispatch(new AddProfileAgentCommand($profileId, $actorId));
    }

    /**
     * The AddProfileAgentCommand for a caller to yield in its own batch.
     *
     * @param  string  $profileId
     * @param  string  $actorId
     * @return AddProfileAgentCommand
     */
    public function addProfileAgentCommand(string $profileId, string $actorId): AddProfileAgentCommand
    {
        return new AddProfileAgentCommand($profileId, $actorId);
    }

    /**
     * The CreateHiddenProfileCommand for a caller to yield in its own batch.
     *
     * @param  string  $key
     * @param  CreateProfileData  $data
     * @return CreateHiddenProfileCommand
     */
    public function createHiddenProfileCommand(string $key, CreateProfileData $data): CreateHiddenProfileCommand
    {
        return new CreateHiddenProfileCommand($key, $data);
    }
}
