<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\CreateMessage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;

#[Handles(CreateMessageCommand::class)]
final readonly class CreateMessageHandler extends CommandHandler
{
    /**
     * Creates the actor's message in the inbox with the next number.
     *
     * @param  Inbox  $inbox
     * @param  Actor  $actor
     * @param  CreateMessageData  $data
     * @param  Option<Message>  $repliesToMessage
     * @return Message
     */
    public function handle(
        Inbox $inbox,
        Actor $actor,
        CreateMessageData $data,
        Option $repliesToMessage = new None(),
    ): Message {
        return $inbox->addMessage($actor, $repliesToMessage, $data);
    }
}
