<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\BringBackProfile;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\Models\Profile;

#[Handles(BringBackProfileCommand::class)]
final readonly class BringBackProfileHandler extends CommandHandler
{
    /**
     * Puts the profile back.
     */
    public function handle(Profile $profile, Actor $actor): Profile
    {
        $profile->bringBack($actor);

        return $profile;
    }
}
