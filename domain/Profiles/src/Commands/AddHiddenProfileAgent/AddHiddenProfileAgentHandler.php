<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\AddHiddenProfileAgent;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\Models\Profile;

#[Handles(AddHiddenProfileAgentCommand::class)]
final readonly class AddHiddenProfileAgentHandler extends CommandHandler
{
    /**
     * Puts the agent on the hidden profile of the key.
     */
    public function handle(AddHiddenProfileAgentCommand $command, Actor $actor): Profile
    {
        $profile = Profile::query()->hiddenAs($command->key)->firstOrFail();

        $profile->addHiddenAgent($actor);

        return $profile;
    }
}
