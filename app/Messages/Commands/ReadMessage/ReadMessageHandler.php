<?php

declare(strict_types=1);

namespace App\Messages\Commands\ReadMessage;

use App\Actors\ActorReference;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\AssignFirstReadWork\AssignFirstReadWorkCommand;
use App\Messages\Exceptions\InboxUnavailable;
use App\Messages\Message\MessageParticipantSource;
use App\Messages\Models\Message;
use App\Messages\Models\MessageReadEntry;
use App\Messages\ShownMessage;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Resolvers\Messages\MessageReadEntryResolver;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use App\Support\Time\Contracts\ServerClock;
use Generator;

/**
 * Returns the message to a reader attached to its inbox and records that reader's read on the locked message, so two
 * reads of one reader at once raise one MessageRead.
 */
// ----------[ Resolver Scopes ]----------

#[Scoped(Message::class, [
    new IdScope(new EntryValue('command.messageId')),
])]

// ----------[ Attributes ]----------

#[AtomicChildren('Reading work belongs to the read.')]
final readonly class ReadMessageHandler implements CommandHandler
{
    /**
     * @param  MessageResolver<Message>  $message
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private MessageResolver $message,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,
        private MessageParticipantSource $participants,
        #[Resolver]
        private MessageReadEntryResolver $messageReadEntryResolver,
        #[Resolver]
        private InboxMemberResolver $inboxMemberResolver,

    ) {}

    /**
     * @return Generator<int, AssignFirstReadWorkCommand, null, ShownMessage>
     *
     * @throws InboxUnavailable
     */
    public function handle(ReadMessageCommand $command): Generator
    {
        $reader = $this->participants->reader($command->dispatchedBy());
        $message = $this->message->resolve();

        if (! $this->inboxMemberResolver->isAttached($message->inbox_id, ActorReference::of($reader))->resolve()) {
            throw InboxUnavailable::forActor($message->inbox_id);
        }

        $entry = $this->messageReadEntryResolver->forReader($message, $reader)->optional()->resolve();
        $at = $this->clock->now();

        if ($entry->isDefined()) {
            $entry->get()->readAgain($at);
        } elseif (MessageReadEntry::create($message, $reader, $at)) {
            yield new AssignFirstReadWorkCommand($message->id);
        }

        return ShownMessage::of($message);
    }
}
