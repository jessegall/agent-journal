<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Messages\Events\MessageDeliveryChanged;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use Domain\Chat\Models\Chat;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Resolvers\ChatResolver;
use PhpOption\Option;

// ----------[ Attributes ]----------

#[InCommandTransaction]

/**
 * Once a message's delivery moves, arriving, failing or queued again, its chat entry is read again with its ticks; it
 * writes the entry within the command that moved the delivery, as nothing is written outside a command.
 */
final readonly class ReloadMessageDelivery implements Listener
{
    /**
     * @param  ChatResolver<Option<Chat>>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('inboxId')]
        private ChatResolver $chat,

    ) {}

    public function handle(MessageDeliveryChanged $event): void
    {
        $chat = $this->chat->resolve();
        $entry = $chat->flatMap(static fn (Chat $held) => $held->entryOfMessage($event->messageId));
        $entry->forAll(static fn (ChatMessage $held) => $held->reload());
    }
}
