<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Support;

use App\Drivers\Claude\ClaudeAccountProvider;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Commands\WriteShippedProfile\WriteShippedProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Jobs\WriteShippedProfiles;
use Domain\Profiles\Models\Profile;

/**
 * Ships profiles for a test, and changes them as a user does.
 */
trait ShipsProfiles
{
    /**
     * Writes a profile the journal ships under the key, with the brief.
     */
    private function ship(string $brief, string $key = 'trial'): Profile
    {
        $data = CreateProfileData::new(name: 'Trial', driver: new ClaudeAccountProvider(), model: 'sonnet', brief: $brief);

        $this->dispatch(new WriteShippedProfileCommand($key, $data));

        return Profile::query()->withRemoved()->shippedAs($key)->sole();
    }

    /**
     * Writes the profiles this version ships and gives the reviewer.
     */
    private function reviewer(): Profile
    {
        $this->app->call([new WriteShippedProfiles(), 'handle']);

        return Profile::query()->shippedAs('reviewer')->sole();
    }

    /**
     * Gives the profile another brief as the acting user.
     */
    private function rewrite(Profile $profile, string $brief): void
    {
        $this->dispatch(new UpdateProfileCommand($profile->id, UpdateProfileData::new(brief: $brief)));
    }
}
