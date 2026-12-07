<?php

declare(strict_types=1);

namespace App\Messages\Commands\HandleMessageRead;

use App\Actors\ActorReference;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Contracts\MessageReaderPolicy;
use App\Messages\Enums\ReaderAction;
use App\Messages\Message\MessageParticipantSource;
use App\Messages\Models\Message;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Time\Contracts\ServerClock;

/**
 * Admits the dispatching actor's independent grant on the message; a reader never takes part for someone else, and
 * a replay answers the saved grant and raises nothing more.
 */
final readonly class HandleMessageReadHandler implements CommandHandler
{
    /**
     * @param  MessageResolver<Message>  $message
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private MessageResolver $message,

        // ----------[ Dependencies ]----------

        private MessageParticipantSource $participants,
        private MessageReaderPolicy $policy,
        private ServerClock $clock,

    ) {}

    public function handle(HandleMessageReadCommand $command): bool
    {
        $message = $this->message->resolve();
        $reader = $command->actor();

        if (! $this->mayParticipate($message, $reader)) {
            return false;
        }

        $this->grant($message, $reader);

        return true;
    }

    /**
     * Whether the reader may take part: the message expects a reply, the reader is attached to its inbox now, it read
     * the message, and its reader policy answers taking part.
     */
    private function mayParticipate(Message $message, ActorReference $reader): bool
    {
        $entry = $this->participants->reader($reader);

        return $message->expectsReply()
            && $message->inbox->hasActiveMember($reader)
            && $message->readEntryOf($entry)->isDefined()
            && $this->policy->actionFor($reader) === ReaderAction::Participate;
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
