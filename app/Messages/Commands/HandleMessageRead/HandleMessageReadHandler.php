<?php

declare(strict_types=1);

namespace App\Messages\Commands\HandleMessageRead;

use App\Actors\ActorReference;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Enums\ReaderAction;
use App\Messages\Message\MessageWorkAccess;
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

        private MessageWorkAccess $access,
        private ServerClock $clock,

    ) {}

    public function handle(HandleMessageReadCommand $command): bool
    {
        $message = $this->message->resolve();
        $reader = $command->actor();

        if (! $this->access->allows($message, $reader, ReaderAction::Participate)) {
            return false;
        }

        $this->grant($message, $reader);

        return true;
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
