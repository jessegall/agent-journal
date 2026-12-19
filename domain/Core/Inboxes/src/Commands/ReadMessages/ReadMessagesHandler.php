<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\ReadMessages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;

/**
 * Handles the reading of some messages of an inbox.
 */
#[Handles(ReadMessagesCommand::class)]
final readonly class ReadMessagesHandler extends CommandHandler
{
    /**
     * Records the actor as a reader of those of the messages it has not read.
     */
    public function handle(ReadMessagesCommand $command, Inbox $inbox, Actor $actor): Inbox
    {
        $unread = $inbox->getMessagesUnreadBy($actor, $command->messageIds);

        Message::readAll($unread, $actor);

        return $inbox;
    }
}
