<?php

declare(strict_types=1);

namespace App\Messages\Commands\RetryDelivery;

use App\Actors\ActorReference;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Exceptions\InboxUnavailable;
use App\Messages\Message\MessageParticipantSource;
use App\Messages\Models\Message;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

// ----------[ Resolver Scopes ]----------

#[Scoped(Message::class, [
    new IdScope(new EntryValue('command.messageId')),
])]

// ----------[ Class ]----------

/**
 * Only the message's own sender may queue it again; anyone else is refused as if the message were not there.
 */
final readonly class RetryDeliveryHandler implements CommandHandler
{
    /**
     * @param  MessageResolver<Message>  $message
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE)]
        private MessageResolver $message,

        // ----------[ Dependencies ]----------

        private MessageParticipantSource $participants,

    ) {}

    /**
     * @throws InboxUnavailable
     */
    public function handle(RetryDeliveryCommand $command): void
    {
        $message = $this->message->resolve();
        $sender = ActorReference::of($this->participants->sender($command->dispatchedBy()));

        if (! $message->sender->isSameAs($sender)) {
            throw InboxUnavailable::forActor($message->inbox_id);
        }

        $message->retryDelivery();
    }
}
