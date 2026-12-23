<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\UpdateProfile;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Models\Profile;

#[Handles(UpdateProfileCommand::class)]
final readonly class UpdateProfileHandler extends CommandHandler
{
    /**
     * Updates the profile with the given changes.
     */
    public function handle(UpdateProfileCommand $command, Profile $profile, UpdateProfileData $data): Profile
    {
        $profile->updateWith($data, $command->changesGrants);

        return $profile;
    }
}
