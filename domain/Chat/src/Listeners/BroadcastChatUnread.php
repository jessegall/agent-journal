<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Messages\Events\MessageRead;
use Domain\Chat\Events\ChatUnreadChanged;
use Generator;

/**
 * A first read of a message changes the unread count of its chat, so the chat's members read that count again.
 *
 * @deprecated
 */
final readonly class BroadcastChatUnread implements Listener
{
    public function handle(MessageRead $event): Generator
    {
        yield new ChatUnreadChanged($event->inboxId);
    }
}
