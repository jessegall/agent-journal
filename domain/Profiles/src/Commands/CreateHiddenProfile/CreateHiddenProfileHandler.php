<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\CreateHiddenProfile;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Dtos\CreateHiddenProfile;
use Domain\Profiles\Models\Profile;

#[Handles(CreateHiddenProfileCommand::class)]
final readonly class CreateHiddenProfileHandler extends CommandHandler
{
    /**
     * Changes the hidden profile of the key to the values, or creates it.
     */
    public function handle(CreateHiddenProfileCommand $command, Actor $actor, CreateProfileData $data): Profile
    {
        $hidden = Profile::query()->hiddenAs($command->key)->option();

        if ($hidden->isEmpty()) {
            $hiddenData = CreateHiddenProfile::from(['key' => $command->key, 'profile' => $data]);

            return Profile::createHidden($actor, $hiddenData);
        }

        $hidden->get()->updateHidden($data);

        return $hidden->get();
    }
}
