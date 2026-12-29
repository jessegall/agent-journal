<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\RemoveShippedProfile;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\Models\Profile;

/**
 * Takes away the profile the journal no longer ships.
 */
#[Handles(RemoveShippedProfileCommand::class)]
final readonly class RemoveShippedProfileHandler extends CommandHandler
{
    /**
     * Removes the profile, which only a shipped one can be.
     */
    public function handle(RemoveShippedProfileCommand $command): void
    {
        $profile = Profile::query()->withRemoved()->shippedOutside([])->findOrFail($command->profileId);

        $profile->removeShipped();
    }
}
