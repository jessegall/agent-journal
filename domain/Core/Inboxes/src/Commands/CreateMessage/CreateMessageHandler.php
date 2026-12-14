<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\CreateMessage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;

#[Handles(CreateMessageCommand::class)]
final readonly class CreateMessageHandler extends CommandHandler
{
    /**
     * Creates the actor's message in the inbox with the next number.
     */
    public function handle(CreateMessageCommand $command, Inbox $inbox, Actor $actor, CreateMessageData $data): Message
    {
        $repliesTo = $command->repliesToMessageId->map($inbox->getMessage(...));
        $uploads = $inbox->getUploads($command->uploadIds)->values()->all();

        return $inbox->createMessage($actor, $repliesTo, $uploads, $data);
    }
}
