<?php

declare(strict_types=1);

namespace Domain\Integrations\Listeners;

use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Events\InboxMemberAdded;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;
use Domain\Integrations\Support\ChatMemberMemory;

/**
 * Forgets who was in a chat once someone joined or left it, so no account stays open to those who were there before.
 */
final readonly class ForgetChatMembers
{
    public function __construct(private ChatMemberMemory $members) {}

    /**
     * Forgets the members kept for the chat.
     */
    public function handle(InboxDeleted|InboxMemberAdded|InboxMemberRemoved $change): void
    {
        $this->members->forget($change->inboxId);
    }
}
