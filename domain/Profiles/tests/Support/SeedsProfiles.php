<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Profiles\Commands\AddHiddenProfileAgent\AddHiddenProfileAgentCommand;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Resources\ProfileResource;

/**
 * Makes profiles, and agents to work by them.
 */
trait SeedsProfiles
{
    use SeedsAccounts;

    /**
     * A saved profile, with the given values in place of its usual ones.
     *
     * @param  array<string, mixed>  $values
     * @return ProfileResource
     */
    protected function profile(array $values = []): ProfileResource
    {
        return $this->dispatch(new CreateProfileCommand(self::profileData($values)));
    }

    /**
     * The hidden profile of the key with an agent on it, with the given values in place of its usual ones.
     *
     * @param  string  $key
     * @param  array<string, mixed>  $values
     * @param  Option<string>  $agentActorId
     * @return ProfileResource
     */
    protected function hiddenProfile(
        string $key,
        array $values = [],
        Option $agentActorId = new None(),
    ): ProfileResource {
        $agentId = $agentActorId->getOrCall(fn (): string => $this->newActor()->actorId());

        return $this->dispatch(new AddHiddenProfileAgentCommand($key, $agentId, self::profileData($values)));
    }

    /**
     * The usual values of a profile, with the given ones in their place.
     *
     * @param  array<string, mixed>  $values
     * @return CreateProfileData
     */
    private static function profileData(array $values): CreateProfileData
    {
        return CreateProfileData::validateAndCreate([
            'name' => 'Worker',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
            ...$values,
        ]);
    }
}
