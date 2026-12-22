<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\Option;
use Domain\Profiles\Commands\AddHiddenProfileAgent\AddHiddenProfileAgentCommand;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Contracts\HiddenProfile;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;
use Override;

/**
 * The reads and writes of the profiles for other domains.
 */
final readonly class ProfilesApi implements Contracts\ProfilesApi, DomainApi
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
    public function journalDispatchRefusal(string $actorId): Option
    {
        return Profile::query()
            ->forAgent($actorId)
            ->option()
            ->flatMap(static fn (Profile $profile): Option => $profile->journalDispatchRefusal());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function grantedValues(string $actorId, string $key, string $journalTool): array
    {
        return Profile::query()->forAgent($actorId)->option()
            ->map(static fn (Profile $profile): array => $profile->access->grantedValues($key, $journalTool))
            ->getOrElse([]);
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
        $access = ProfileAccessData::from([
            'tools' => $profile->tools(),
            'journalTools' => $profile->journalTools(),
        ]);

        $data = CreateProfileData::new($profile->name(), $driver, $model, $profile->brief(), $effort, access: $access);

        $this->commands->dispatch(new AddHiddenProfileAgentCommand($profile->key(), $actorId, $data));
    }

    /**
     * The profiles users can choose.
     *
     * @return ModelQuery<Profile>
     */
    private function records(): ModelQuery
    {
        return Profile::query()->offered();
    }

    /**
     * {@inheritDoc}
     */
    private function unfiltered(): ProfileFilters
    {
        return ProfileFilters::all();
    }
}
