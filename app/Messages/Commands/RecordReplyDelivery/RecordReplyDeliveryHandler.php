<?php

declare(strict_types=1);

namespace App\Messages\Commands\RecordReplyDelivery;

use App\Bus\Contracts\CommandHandler;
use App\Messages\Models\Message;
use App\Messages\Models\MessageHandling;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use App\Support\Time\Contracts\ServerClock;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(Message::class, new PredicateScope('grantedUnansweredBy', new Bind('reader')))]

/**
 * Marks the reader's grant on the message delivered, once, while the reader still has the message to answer.
 */
final readonly class RecordReplyDeliveryHandler implements CommandHandler
{
    /**
     * @param  MessageResolver<Message>  $message
     * @param  MessageResolver<Option<Message>>  $unanswered
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Scoped]
        private MessageResolver $message,

        #[Optional, Bind('messageId')]
        private MessageResolver $unanswered,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,

    ) {}

    public function handle(RecordReplyDeliveryCommand $command): void
    {
        $message = $this->message->resolve();

        $found = $message->handlingBy($command->reader);
        $undelivered = $found->filter(static fn (MessageHandling $handling) => $handling->delivered_at === null);

        if ($undelivered->isEmpty() || ! $this->unanswered->exists()) {
            return;
        }

        $undelivered->get()->markDelivered($this->clock->now());
    }
}
