<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\CreateTurnReply;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Events\TurnReplyWritten;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Generator;

#[Handles(CreateTurnReplyCommand::class)]
final readonly class CreateTurnReplyHandler extends CommandHandler
{
    /**
     * Creates the actor's reply in the inbox, and says it ended the run's turn once it is committed.
     *
     * @param  CreateTurnReplyCommand  $command
     * @param  Inbox  $inbox
     * @param  Actor  $actor
     * @param  CreateMessageData  $data
     * @return Generator<int, BusMessage, mixed, Message>
     */
    public function handle(
        CreateTurnReplyCommand $command,
        Inbox $inbox,
        Actor $actor,
        CreateMessageData $data,
    ): Generator {
        $repliesTo = $command->repliesToMessageId->map($inbox->getMessage(...));
        $message = $inbox->addMessage($actor, $repliesTo, $data);

        yield new TurnReplyWritten($command->inboxId, $command->origin, $message->id);

        return $message;
    }
}
