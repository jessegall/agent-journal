<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\GiveProjectToChat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;

#[Handles(GiveProjectToChatCommand::class)]
final readonly class GiveProjectToChatHandler extends CommandHandler
{
    /**
     * Gives the project to the chat; an agent gives a chat nothing.
     */
    public function handle(GiveProjectToChatCommand $command, Project $project, Actor $actor): void
    {
        if (new UserActorType()->includes($actor)) {
            $project->giveTo($command->inboxId, $actor);
        }
    }
}
