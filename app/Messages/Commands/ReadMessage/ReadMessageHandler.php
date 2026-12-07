<?php

declare(strict_types=1);

namespace App\Messages\Commands\ReadMessage;

use App\Actors\ActorReference;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\AssignFirstReadWork\AssignFirstReadWorkCommand;
use App\Messages\Contracts\MessageReceiver;
use App\Messages\Contracts\MessageSender;
use App\Messages\Exceptions\InboxUnavailable;
use App\Messages\Message\MessageParticipantSource;
use App\Messages\Models\Message;
use App\Messages\Models\MessageReadEntry;
use App\Messages\ShownMessage;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Time\Contracts\ServerClock;
use Generator;

/**
 * Returns the message to a reader attached to its inbox and records that reader's read on the locked message, so two
 * reads of one reader at once raise one MessageRead.
 */
#[Atomic]
final readonly class ReadMessageHandler implements CommandHandler
{
    /**
     * @param  MessageResolver<Message>  $message
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private MessageResolver $message,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,
        private MessageParticipantSource $participants,

    ) {}

    /**
     * @return Generator<int, AssignFirstReadWorkCommand, null, ShownMessage>
     *
     * @throws InboxUnavailable
     */
    public function handle(ReadMessageCommand $command): Generator
    {
        $actor = $command->actor();

        $reader = $this->participants->reader($actor);

        $message = $this->message->resolve();

        $this->assertActiveMember($message, $reader);

        if ($this->markRead($message, $reader)) {
            yield new AssignFirstReadWorkCommand($message->id);
        }

        return ShownMessage::of($message);
    }

    private function assertActiveMember(Message $message, MessageSender&MessageReceiver $reader): void
    {
        $reference = ActorReference::of($reader);

        if (! $message->inbox->hasActiveMember($reference)) {
            throw InboxUnavailable::forActor($message->inbox_id);
        }
    }

    private function markRead(Message $message, MessageSender&MessageReceiver $reader): bool
    {
        $entry = $message->readEntryOf($reader);
        $at = $this->clock->now();

        if ($entry->isDefined()) {
            $entry->get()->readAgain($at);

            return false;
        }

        return MessageReadEntry::create($message, $reader, $at);
    }
}
