<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\CreateMessage;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Jobs\MentionLinker;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Support\MessageCauseReader;
use Generator;

#[Handles(CreateMessageCommand::class)]
final readonly class CreateMessageHandler extends CommandHandler
{
    public function __construct(private MessageCauseReader $causes) {}

    /**
     * Creates the actor's message in the inbox with the next number, and looks for the records it names afterwards.
     *
     * @param  CreateMessageCommand  $command
     * @param  Inbox  $inbox
     * @param  Actor  $actor
     * @param  CreateMessageData  $data
     * @param  Option<Message>  $repliesToMessage
     * @return Generator<int, MentionLinker, mixed, Message>
     */
    public function handle(
        CreateMessageCommand $command,
        Inbox $inbox,
        Actor $actor,
        CreateMessageData $data,
        Option $repliesToMessage = new None(),
    ): Generator {
        foreach ($command->sendKey as $key) {
            $sent = $inbox->messages()->sentAs($actor->actorId(), $key)->lockForUpdate()->option();

            foreach ($sent as $message) {
                $message->reviseFromBrowser(UpdateMessageData::new($data->body), $command->sendRevision);

                return $message;
            }
        }

        $message = $inbox->addMessage($actor, $repliesToMessage, $data, $command->writtenAt);

        $answered = $repliesToMessage->flatMap(static fn (Message $given): Option => $given->cause);

        foreach ($this->causes->causeOf($actor, [...$answered]) as $cause) {
            $message->keepCause($cause);
        }

        foreach ($command->sendKey as $key) {
            $message->keepSendKey($key, $command->sendRevision);
        }

        yield new MentionLinker($command->inboxId, $message->id);

        return $message;
    }
}
