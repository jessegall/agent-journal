<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\RemoveMessageReaction;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Models\Message;

#[Handles(RemoveMessageReactionCommand::class)]
final readonly class RemoveMessageReactionHandler extends CommandHandler
{
    /**
     * Removes the actor's reaction from the message.
     */
    public function handle(Message $message, Actor $actor, MessageReactionData $data): Message
    {
        $message->removeReaction($actor, $data->reaction);

        return $message;
    }
}
