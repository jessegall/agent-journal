<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Actors\ActorsApi;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\Resources\ProfileResource;

/**
 * Makes profiles, and agents to work by them.
 */
trait SeedsProfiles
{
    /**
     * A saved profile, with the given values in place of its usual ones.
     *
     * @param  array<string, mixed>  $values
     * @return ProfileResource
     */
    protected function profile(array $values = []): ProfileResource
    {
        $data = CreateProfileData::from([
            'name' => 'Worker',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
            ...$values,
        ]);

        return $this->domain(ProfilesApi::class)->create($data);
    }

    /**
     * An actor of an agent.
     */
    protected function agentActor(): Actor
    {
        $actors = $this->domain(ActorsApi::class);

        return $actors->findOrFail($actors->create()->id);
    }
}
