<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Support;

use App\Drivers\Claude\ClaudeAccountProvider;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Resources\ProfileResource;

/**
 * Seeds a profile of the signed-in actor.
 */
trait SeedsOwnProfiles
{
    /**
     * A new profile for work on code.
     */
    private function profile(): ProfileResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateProfileCommand(
                CreateProfileData::new(
                    name: 'Worker',
                    driver: new ClaudeAccountProvider(),
                    model: 'sonnet',
                    brief: 'Write the code the task asks for.',
                ),
            ),
        );
    }
}
