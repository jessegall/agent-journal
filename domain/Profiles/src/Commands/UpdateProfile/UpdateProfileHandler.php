<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\UpdateProfile;

use App\Engine\Actors\Contracts\Actor;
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
    public function handle(
        UpdateProfileCommand $command,
        Actor $actor,
        Profile $profile,
        UpdateProfileData $data,
    ): Profile {
        $profile->updateWith($actor, $data, $command->changesGrants);

        return $profile;
    }
}
