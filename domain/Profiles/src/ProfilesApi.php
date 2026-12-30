<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Domain\Profiles\Commands\AddHiddenProfileAgent\AddHiddenProfileAgentCommand;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Commands\RefreshShippedProfiles\RefreshShippedProfilesCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Contracts\HiddenProfile;
use Domain\Profiles\Contracts\NewProfile;
use Domain\Profiles\Contracts\ProfileContract;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The reads and writes of the profiles for other domains.
 */
#[Scoped]
final readonly class ProfilesApi implements Contracts\ProfilesApi
{
    /**
     * @use AccessesResources<Profile, ProfileResource, ProfileFilters>
     */
    use AccessesResources;

    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function create(array $values): ProfileContract
    {
        $data = CreateProfileData::validateAndCreate($values);

        return $this->commands->dispatch(new CreateProfileCommand($data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function update(string $profileId, array $values): ProfileContract
    {
        $data = UpdateProfileData::validateAndCreate($values);

        return $this->commands->dispatch(new UpdateProfileCommand($profileId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(string $profileId): void
    {
        $this->commands->dispatch(new DeleteProfileCommand($profileId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addAgent(string $profileId, string $actorId): void
    {
        $this->commands->dispatch(new AddProfileAgentCommand($profileId, $actorId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addHiddenAgent(
        string $actorId,
        HiddenProfile $profile,
        AccountProvider $driver,
        string $model,
        string $effort,
    ): void {
        $data = self::dataOf($profile, $driver, $model, $effort);

        $this->commands->dispatch(new AddHiddenProfileAgentCommand($profile->key(), $actorId, $data));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function refreshShipped(): void
    {
        $this->commands->dispatch(new RefreshShippedProfilesCommand());
    }

    /**
     * The values of the described profile, whose agents run the model of the driver.
     */
    private static function dataOf(
        NewProfile $profile,
        AccountProvider $driver,
        string $model,
        string $effort,
    ): CreateProfileData {
        return CreateProfileData::new(
            $profile->name(),
            $driver,
            $model,
            $profile->brief(),
            $effort,
            access: $profile->access(),
        );
    }

    /**
     * The profiles users can choose; the filter of what holds an agent also gives those the journal keeps for itself.
     *
     * @return ModelQuery<Profile>
     */
    private function records(): ModelQuery
    {
        return Profile::query()->withGlobalScope(ProfileFilters::OFFERED, static function (ModelQuery $query): void {
            $query->scopes(['offered']);
        });
    }

    /**
     * {@inheritDoc}
     */
    private function unfiltered(): ProfileFilters
    {
        return ProfileFilters::all();
    }
}
