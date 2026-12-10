<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Inboxes\Events\InboxEvent;
use App\Inboxes\Events\InboxJoined;
use App\Inboxes\Events\InboxLeft;
use Domain\Chat\Events\ChatMembersChanged;
use Generator;

/**
 * An actor joining or leaving a chat changes its members, so the members it has now read them again; one who left
 * hears nothing more of the chat.
 *
 * @deprecated
 */
final readonly class BroadcastChatMembers implements Listener
{
    public function handle(InboxEvent $fact): Generator
    {
        if ($this->changesMembers($fact)) {
            yield new ChatMembersChanged($fact->inboxId);
        }
    }

    private function changesMembers(InboxEvent $fact): bool
    {
        return $fact instanceof InboxJoined || $fact instanceof InboxLeft;
    }
}
