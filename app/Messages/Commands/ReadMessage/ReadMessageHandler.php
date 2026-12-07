<?php

declare(strict_types=1);

namespace App\Messages\Commands\ReadMessage;

use App\Actors\ActorReference;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Models\Inbox;
use App\Messages\Commands\AssignFirstReadWork\AssignFirstReadWorkCommand;
use App\Messages\Contracts\MessageReceiver;
use App\Messages\Contracts\MessageSender;
use App\Messages\Exceptions\InboxUnavailable;
use App\Messages\Message\MessageParticipantSource;
use App\Messages\Models\Message;
use App\Messages\Models\MessageReadEntry;
use App\Messages\ShownMessage;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\MessageScope;
use App\Support\Time\Contracts\ServerClock;
use Generator;

// ----------[ Scopes ]----------

#[Scoped(Inbox::class, new MessageScope())]

// ----------[ Attributes ]----------

#[Atomic]

/**
 * Returns the message to a reader attached to its inbox and records that reader's read on the locked message, so two
 * reads of one reader at once raise one MessageRead.
 */
final readonly class ReadMessageHandler implements CommandHandler
{
    /**
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private InboxResolver $inbox,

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
        $message = $this->inbox->resolve()->messages()->findOrFail($command->messageId);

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
