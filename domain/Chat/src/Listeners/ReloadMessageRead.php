<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Messages\Events\MessageRead;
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
 * Once a member reads a message for the first time, its chat entry is read again, so the sender sees it read.
 */
final readonly class ReloadMessageRead implements Listener
{
    /**
     * @param  ChatMessageResolver<Option<ChatMessage>>  $message
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private ChatMessageResolver $message,

    ) {}

    public function handle(MessageRead $event): void
    {
        $entry = $this->message->resolve();
        $entry->forAll(static fn (ChatMessage $held) => $held->reload());
    }
}
