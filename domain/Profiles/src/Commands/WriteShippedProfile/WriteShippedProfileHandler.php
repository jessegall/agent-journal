<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\WriteShippedProfile;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Models\Profile;

/**
 * Creates the shipped profile, or gives the one there the values this version ships it with.
 */
#[Handles(WriteShippedProfileCommand::class)]
final readonly class WriteShippedProfileHandler extends CommandHandler
{
    /**
     * Writes the profile of the shipped key.
     */
    public function handle(WriteShippedProfileCommand $command, Actor $actor, CreateProfileData $data): void
    {
        $written = Profile::query()->withRemoved()->shippedAs($command->shippedKey)->option();

        foreach ($written as $profile) {
            $profile->updateShipped(Profile::versionOf($command->shippedKey, $data));

            return;
        }

        Profile::createShipped($actor, $command->shippedKey, $data);
    }
}
