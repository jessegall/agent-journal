<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\AddMessageReaction;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Models\Message;

#[Handles(AddMessageReactionCommand::class)]
final readonly class AddMessageReactionHandler extends CommandHandler
{
    /**
     * Adds the actor's reaction to the message.
     */
    public function handle(Message $message, Actor $actor, MessageReactionData $data): Message
    {
        $message->addReaction($actor, $data->reaction);

        return $message;
    }
}
