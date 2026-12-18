<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\AddProfileAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\Models\Profile;

#[Handles(AddProfileAgentCommand::class)]
final readonly class AddProfileAgentHandler extends CommandHandler
{
    /**
     * Takes the agent off the profile it had and puts it on this one.
     */
    public function handle(AddProfileAgentCommand $command, Profile $profile, Actor $actor): Profile
    {
        foreach (Profile::query()->forAgent($command->actorId)->get() as $previous) {
            $previous->removeAgent($actor);
        }

        $profile->addAgent($actor);

        return $profile;
    }
}
