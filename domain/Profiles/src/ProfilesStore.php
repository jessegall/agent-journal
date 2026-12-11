<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ListQuery;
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
final readonly class ProfilesStore
{
    /**
     * The name of the profile the journal ships as the default, chosen first on the New chat page.
     */
    public const string DEFAULT_PROFILE = 'Coordinator';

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
        return Profile::query()->withId($id)->firstOrFail();
    }

    /**
     * Every profile, newest number first, for a list page to page.
     *
     * @return ListQuery<Profile>
     */
    public function listQuery(): ListQuery
    {
        return new ListQuery(Profile::query()->coordinatorFirst()->newestNumberFirst());
    }

    /**
     * Every profile, in the list's order.
     *
     * @return Collection<int, Profile>
     */
    public function all(): Collection
    {
        return Profile::query()->coordinatorFirst()->newestNumberFirst()->get();
    }

    /**
     * Whether any profile exists.
     */
    public function hasAny(): bool
    {
        return Profile::query()->exists();
    }

    // ----------[ Writes ]----------

    /**
     * Creates a profile for the actor and gives back its resource.
     */
    public function create(Actor $actor, CreateProfileData $data): ProfileResource
    {
        return $this->commands->dispatch(new CreateProfileCommand($actor->getKey(), $data));
    }

    /**
     * Updates the profile and gives back its resource.
     */
    public function update(Actor $actor, string $profileId, UpdateProfileData $data): ProfileResource
    {
        return $this->commands->dispatch(new UpdateProfileCommand(
            $actor->getKey(),
            $profileId,
            $data,
        ));
    }

    /**
     * Deletes the profile.
     */
    public function delete(Actor $actor, string $profileId): void
    {
        $this->commands->dispatch(new DeleteProfileCommand($actor->getKey(), $profileId));
    }
}
