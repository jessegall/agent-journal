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
     * Updates the profile with the given changes, and requests the addresses it may not reach yet.
     */
    public function handle(
        UpdateProfileCommand $command,
        Actor $actor,
        Profile $profile,
        UpdateProfileData $data,
    ): Profile {
        $profile->updateWith($actor, $data, $command->changesGrants);
        $profile->endOpenedRequests();
        $profile->requestAddresses($actor, $data, $command->reason);

        return $profile;
    }
}
