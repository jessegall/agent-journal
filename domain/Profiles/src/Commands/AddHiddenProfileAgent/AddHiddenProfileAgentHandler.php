<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\AddHiddenProfileAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Dto\CreateHiddenProfileData;
use Domain\Profiles\Models\Profile;

#[Handles(AddHiddenProfileAgentCommand::class)]
final readonly class AddHiddenProfileAgentHandler extends CommandHandler
{
    /**
     * Brings the hidden profile of the key up to the values, or creates it, and puts the agent on it.
     */
    public function handle(
        AddHiddenProfileAgentCommand $command,
        Actor $agentActor,
        Actor $actor,
        CreateProfileData $data,
    ): Profile {
        $hiddenData = new CreateHiddenProfileData($command->key, $data);
        $hidden = Profile::query()->hiddenAs($command->key)->option();

        foreach ($hidden as $profile) {
            $profile->updateHidden($data);
        }

        $profile = $hidden->getOrCall(static fn (): Profile => Profile::createHidden($actor, $hiddenData));

        $profile->addHiddenAgent($agentActor);

        return $profile;
    }
}
