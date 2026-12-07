<?php

declare(strict_types=1);

namespace App\Messages\Commands\GrantMessageWork;

use App\Actors\ActorReference;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Models\Inbox;
use App\Messages\Contracts\MessageReaderPolicy;
use App\Messages\Enums\ReaderAction;
use App\Messages\Message\MessageParticipantSource;
use App\Messages\Models\Message;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\MessageScope;
use App\Support\Time\Contracts\ServerClock;

// ----------[ Scopes ]----------

#[Scoped(Inbox::class, new MessageScope())]

/**
 * Admits the dispatching actor's independent grant on the message; a reader never takes part for someone else, and
 * a replay answers the saved grant and raises nothing more.
 */
final readonly class GrantMessageWorkHandler implements CommandHandler
{
    /**
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private InboxResolver $inbox,

        // ----------[ Dependencies ]----------

        private MessageParticipantSource $participants,
        private MessageReaderPolicy $policy,
        private ServerClock $clock,

    ) {}

    public function handle(GrantMessageWorkCommand $command): bool
    {
        $reader = $command->actor();

        // The reader's policy is asked first, so a reader that only reads never locks the inbox.
        if ($this->policy->actionFor($reader) !== ReaderAction::Participate) {
            return false;
        }

        $message = $this->inbox->resolve()->getMessage($command->messageId);

        if (! $this->canParticipate($message, $reader)) {
            return false;
        }

        $this->grant($message, $reader);

        return true;
    }

    /**
     * Whether the reader may take part in the message: it expects a reply, the reader is attached to its inbox now and
     * read it.
     */
    private function canParticipate(Message $message, ActorReference $reader): bool
    {
        $entry = $this->participants->reader($reader);

        return $message->expectsReply()
            && $message->inbox->hasActiveMember($reader)
            && $message->readEntryOf($entry)->isDefined();
    }

    /**
     * Saves the reader's grant on the message, once.
     */
    private function grant(Message $message, ActorReference $reader): void
    {
        if ($message->handlingBy($reader)->isDefined()) {
            return;
        }

        $now = $this->clock->now();
        $message->advanceHandlingRevision();
        $message->createMessageHandling($reader, $now);
    }
}
