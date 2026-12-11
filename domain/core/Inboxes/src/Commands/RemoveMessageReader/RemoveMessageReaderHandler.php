<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\RemoveMessageReader;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Models\Message;

#[Handles(RemoveMessageReaderCommand::class)]
final readonly class RemoveMessageReaderHandler extends CommandHandler
{
    /**
     * Removes the actor from the message's readers.
     */
    public function handle(Message $message, Actor $actor): Message
    {
        $message->removeReader($actor);

        return $message;
    }
}
