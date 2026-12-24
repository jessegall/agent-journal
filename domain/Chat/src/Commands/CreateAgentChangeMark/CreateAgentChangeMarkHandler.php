<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateAgentChangeMark;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\InboxContract;

#[Handles(CreateAgentChangeMarkCommand::class)]
final readonly class CreateAgentChangeMarkHandler extends CommandHandler
{
    /**
     * Creates the mark of the change.
     */
    public function handle(CreateAgentChangeMarkCommand $command, Actor $actor, InboxContract $inbox): ChatMark
    {
        return ChatMark::createAgentChange($actor, $inbox, $command->change, $command->messageAt);
    }
}
