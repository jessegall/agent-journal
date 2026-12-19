<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Support;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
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
        $data = CreateProfileData::validateAndCreate([
            'name' => 'Worker',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
            ...$values,
        ]);

        return $this->dispatch(new CreateProfileCommand($data));
    }
}
