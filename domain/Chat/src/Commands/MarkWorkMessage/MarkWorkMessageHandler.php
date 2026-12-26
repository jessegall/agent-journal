<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\MarkWorkMessage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\InboxContract;

#[Handles(MarkWorkMessageCommand::class)]
final readonly class MarkWorkMessageHandler extends CommandHandler
{
    /**
     * Creates the mark of the message.
     */
    public function handle(MarkWorkMessageCommand $command, Actor $actor, InboxContract $inbox): ChatMark
    {
        return ChatMark::createChildMark($actor, $inbox, $command->workMessageId);
    }
}
