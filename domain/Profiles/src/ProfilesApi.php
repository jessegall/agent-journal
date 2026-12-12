<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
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
     * The profile with the id, if there is one.
     *
     * @return Option<Profile>
     */
    public function find(string $id): Option
    {
        return Profile::findById($id);
    }

    /**
     * Returns the profile with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Profile
    {
        return Profile::query()->findOrFail($id);
    }

    /**
     * The profile the journal ships as the default, if it is there.
     *
     * @return Option<Profile>
     */
    public function shippedDefault(): Option
    {
        return Profile::query()->named(Profile::DEFAULT_NAME)->option();
    }

    /**
     * Every profile, in the list's order.
     *
     * @return Collection<int, Profile>
     */
    public function all(): Collection
    {
        return Profile::query()->mainAgentFirst()->newestNumberFirst()->get();
    }

    /**
     * The profile the agent works by, if it has one.
     *
     * @return Option<Profile>
     */
    public function ofAgent(Actor $agent): Option
    {
        return Profile::query()->ofAgent($agent)->option();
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
}
