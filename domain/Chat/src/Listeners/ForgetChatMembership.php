<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use Domain\Chat\Support\ChatMemberCache;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Events\InboxMemberAdded;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;

/**
 * Forgets who was in a chat once someone joined or left it, so what its agent writes next reaches only its members.
 */
final readonly class ForgetChatMembership
{
    public function __construct(private ChatMemberCache $members) {}

    /**
     * Forgets the members kept for the chat.
     */
    public function handle(InboxDeleted|InboxMemberAdded|InboxMemberRemoved $change): void
    {
        $this->members->forget($change->inboxId);
    }
}
