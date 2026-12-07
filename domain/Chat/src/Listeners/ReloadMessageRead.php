<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Messages\Events\MessageRead;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use Domain\Chat\Models\Chat;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Resolvers\ChatResolver;
use PhpOption\Option;

// ----------[ Attributes ]----------

#[InCommandTransaction]

/**
 * Once a member reads a message for the first time, its chat entry is read again, so the sender sees it read.
 */
final readonly class ReloadMessageRead implements Listener
{
    /**
     * @param  ChatResolver<Option<Chat>>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('inboxId')]
        private ChatResolver $chat,

    ) {}

    public function handle(MessageRead $event): void
    {
        $chat = $this->chat->resolve();
        $entry = $chat->flatMap(static fn (Chat $held) => $held->entryOfMessage($event->messageId));
        $entry->forAll(static fn (ChatMessage $held) => $held->reload());
    }
}
