<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\UpdateMessage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Models\Message;

#[Handles(UpdateMessageCommand::class)]
final readonly class UpdateMessageHandler extends CommandHandler
{
    /**
     * Updates the message on behalf of its writer.
     */
    public function handle(Message $message, Actor $actor, UpdateMessageData $data): Message
    {
        $message->updateWith($actor, $data);

        return $message;
    }
}
