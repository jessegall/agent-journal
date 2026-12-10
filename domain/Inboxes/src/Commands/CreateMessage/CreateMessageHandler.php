<?php

declare(strict_types=1);

namespace Domain\Inboxes\Commands\CreateMessage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Inboxes\Data\CreateMessageData;
use Domain\Inboxes\Models\Inbox;
use Domain\Inboxes\Models\Message;

#[Handles(CreateMessageCommand::class)]
final readonly class CreateMessageHandler extends CommandHandler
{
    /**
     * Creates the actor's message in the inbox with the next number.
     */
    public function handle(Inbox $inbox, Actor $actor, CreateMessageData $data): Message
    {
        return Message::create($inbox, $actor, $data);
    }
}
