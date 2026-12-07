<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Messages\Events\MessageDeliveryChanged;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Resolvers\ChatMessageResolver;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(ChatMessage::class, new PredicateScope('forMessage', new Bind('messageId')))]

// ----------[ Attributes ]----------

#[InCommandTransaction]

/**
 * Once a message's delivery moves, arriving, failing or queued again, its chat entry is read again with its ticks; it
 * writes the entry within the command that moved the delivery, as nothing is written outside a command.
 */
final readonly class ReloadMessageDelivery implements Listener
{
    /**
     * @param  ChatMessageResolver<Option<ChatMessage>>  $message
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private ChatMessageResolver $message,

    ) {}

    public function handle(MessageDeliveryChanged $event): void
    {
        $entry = $this->message->resolve();
        $entry->forAll(static fn (ChatMessage $held) => $held->reload());
    }
}
