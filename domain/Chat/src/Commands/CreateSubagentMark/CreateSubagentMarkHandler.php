<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateSubagentMark;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\InboxContract;

#[Handles(CreateSubagentMarkCommand::class)]
final readonly class CreateSubagentMarkHandler extends CommandHandler
{
    /**
     * Creates the mark of the message.
     */
    public function handle(CreateSubagentMarkCommand $command, Actor $actor, InboxContract $inbox): ChatMark
    {
        return ChatMark::createSubagentMark($actor, $inbox, $command->subagentMessageId);
    }
}
