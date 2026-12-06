<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Messages\Events\MessageRead;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Resolvers\ChatMessageResolver;

/**
 * Once a member reads a message for the first time, its chat entry is read again, so the sender sees it read.
 */
#[InCommandTransaction]
final readonly class ReloadMessageRead implements Listener
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ChatMessageResolver $message,

    ) {}

    public function handle(MessageRead $event): void
    {
        $entry = $this->message->forMessage($event->messageId)->optional()->resolve();
        $entry->forAll(static fn (ChatMessage $held) => $held->reload());
    }
}
