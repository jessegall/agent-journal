<?php

declare(strict_types=1);

namespace App\Messages\Commands\RecordReplyDelivery;

use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Models\Inbox;
use App\Messages\Models\MessageHandling;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\MessageScope;
use App\Support\Time\Contracts\ServerClock;

// ----------[ Scopes ]----------

#[Scoped(Inbox::class, new MessageScope())]

/**
 * Marks the reader's grant on the message delivered, once, while the reader still has the message to answer.
 */
final readonly class RecordReplyDeliveryHandler implements CommandHandler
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

    ) {}

    public function handle(RecordReplyDeliveryCommand $command): void
    {
        $message = $this->inbox->resolve()->getMessage($command->messageId);
        $reader = $command->reader;
        $found = $message->handlingBy($reader);
        $undelivered = $found->filter(static fn (MessageHandling $handling) => $handling->delivered_at === null);

        if ($undelivered->isEmpty() || ! $message->isAwaitingReplyFrom($reader)) {
            return;
        }

        $undelivered->get()->markDelivered($this->clock->now());
    }
}
