<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\DuplicateProfile;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\Data\DuplicateProfileData;
use Domain\Profiles\Models\Profile;

#[Handles(DuplicateProfileCommand::class)]
final readonly class DuplicateProfileHandler extends CommandHandler
{
    /**
     * Creates the copy of the profile.
     */
    public function handle(Actor $actor, Profile $profile, DuplicateProfileData $data): Profile
    {
        return $profile->duplicate($actor, $data);
    }
}
