<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\CreateTurnReply;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use PhpOption\Option;

#[Handles(CreateTurnReplyCommand::class)]
final readonly class CreateTurnReplyHandler extends CommandHandler
{
    /**
     * Creates the actor's reply in the inbox once per turn; none when the reply must answer a question and the turn was
     * shown none.
     *
     * @param  CreateTurnReplyCommand  $command
     * @param  Inbox  $inbox
     * @param  Actor  $actor
     * @param  CreateMessageData  $data
     * @return Option<Message>
     */
    public function handle(CreateTurnReplyCommand $command, Inbox $inbox, Actor $actor, CreateMessageData $data): Option
    {
        $repliesTo = $command->repliesToMessageId->map($inbox->getMessage(...));
        $turn = $command->turnId->map($command->turnReplyOf(...));

        return $inbox->addTurnReply($actor, $command->origin, $repliesTo, $turn, $data);
    }
}
