<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\ReadMessage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;

#[Handles(ReadMessageCommand::class)]
final readonly class ReadMessageHandler extends CommandHandler
{
    /**
     * Records the actor as a reader of the message.
     */
    public function handle(Inbox $inbox, Message $message, Actor $actor): Message
    {
        $inbox->readMessage($actor, $message);

        return $message;
    }
}
