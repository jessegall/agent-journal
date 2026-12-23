<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\CreateProfile;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Models\Profile;

#[Handles(CreateProfileCommand::class)]
final readonly class CreateProfileHandler extends CommandHandler
{
    /**
     * Creates the profile with the next number, and requests the addresses it may not reach yet.
     */
    public function handle(CreateProfileCommand $command, Actor $actor, CreateProfileData $data): Profile
    {
        $profile = Profile::create($actor, $data);

        $profile->requestAddresses($actor, $data, $command->reason);

        return $profile;
    }
}
