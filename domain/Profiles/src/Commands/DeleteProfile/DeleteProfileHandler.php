<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\DeleteProfile;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\Models\Profile;

#[Handles(DeleteProfileCommand::class)]
final readonly class DeleteProfileHandler extends CommandHandler
{
    /**
     * Deletes the profile.
     */
    public function handle(Profile $profile): void
    {
        $profile->delete();
    }
}
