<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\ReadMessages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Handles the reading of some messages of an inbox.
 */
#[Handles(ReadMessagesCommand::class)]
final readonly class ReadMessagesHandler extends CommandHandler
{
    /**
     * Records the actor as a reader of the messages.
     */
    public function handle(ReadMessagesCommand $command, Inbox $inbox, Actor $actor): Inbox
    {
        $inbox->readMessages($actor, $inbox->getMessages($command->messageIds));

        return $inbox;
    }
}
