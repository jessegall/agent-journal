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
        $changes = $data;

        foreach ($command->addSkill as $skillId) {
            $ids = array_values(array_unique([...$profile->skill_ids, $skillId]));
            $changes = UpdateProfileData::new(skillIds: $ids);
        }

        foreach ($command->removeSkill as $skillId) {
            $ids = array_values(array_filter($profile->skill_ids, static fn (string $id): bool => $id !== $skillId));
            $changes = UpdateProfileData::new(skillIds: $ids);
        }

        $profile->updateWith($actor, $changes);
        $profile->endOpenedRequests();
        $profile->requestAddresses($actor, $changes, $command->reason);

        return $profile;
    }
}
