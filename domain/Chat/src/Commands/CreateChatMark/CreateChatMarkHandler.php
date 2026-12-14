<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChatMark;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Models\Inbox;

#[Handles(CreateChatMarkCommand::class)]
final readonly class CreateChatMarkHandler extends CommandHandler
{
    /**
     * Creates the chat mark for the actor.
     */
    public function handle(
        CreateChatMarkCommand $command,
        Actor $actor,
        Inbox $inbox,
        CreateChatMarkData $data,
    ): ChatMark {
        return ChatMark::create($actor, $inbox, $command->toolCallId, $data);
    }
}
