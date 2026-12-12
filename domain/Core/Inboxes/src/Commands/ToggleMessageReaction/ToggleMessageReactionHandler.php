<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\ToggleMessageReaction;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Data\MessageReactionData;
use Domain\Core\Inboxes\Models\Message;

#[Handles(ToggleMessageReactionCommand::class)]
final readonly class ToggleMessageReactionHandler extends CommandHandler
{
    /**
     * Adds the actor's reaction to the message, or removes the one the actor gave.
     */
    public function handle(Message $message, Actor $actor, MessageReactionData $data): Message
    {
        $message->toggleReaction($actor, $data->reaction);

        return $message;
    }
}
