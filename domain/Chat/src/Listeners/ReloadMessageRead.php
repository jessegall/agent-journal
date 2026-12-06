<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Messages\Events\MessageRead;
use Domain\Chat\Resolvers\ChatMessageResolver;

/**
 * Once a member reads a message for the first time, its chat entry is read again, so the sender sees it read.
 */
#[InCommandTransaction]
final readonly class ReloadMessageRead implements Listener
{
    public function handle(MessageRead $event): void
    {
        $entry = ChatMessageResolver::forMessage($event->messageId)->optional()->resolve()->getOrElse(null);
        $entry?->reload();
    }
}
