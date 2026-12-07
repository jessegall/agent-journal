<?php

declare(strict_types=1);

namespace App\Messages\Commands\RecordInboxDelivery;

use App\Bus\Contracts\CommandHandler;
use App\Messages\Models\Message;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use App\Support\Time\Contracts\ServerClock;
use Illuminate\Database\Eloquent\Collection;

// ----------[ Scopes ]----------

#[Scoped(Message::class, new PredicateScope(
    'unreadInInboxAmong',
    new Bind('inboxId'),
    new Bind('reader'),
    new Bind('messageIds'),
))]

/**
 * Marks the messages among these ids that the reader has not read in the inbox delivered.
 */
final readonly class RecordInboxDeliveryHandler implements CommandHandler
{
    /**
     * @param  MessageResolver<Collection<int, Message>>  $messages
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION), Lock]
        private MessageResolver $messages,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,

    ) {}

    public function handle(RecordInboxDeliveryCommand $command): void
    {
        $page = $this->messages->resolve();

        $at = $this->clock->now();

        foreach ($page as $message) {
            $message->markDelivered($at);
        }
    }
}
