<?php

declare(strict_types=1);

namespace App\Messages\Listeners;

use App\Access\Models\User;
use App\Agents\Activity\Contracts\ActivityLog;
use App\Agents\Enums\ActivityType;
use App\Bus\Contracts\Events\Listener;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMember;
use App\Messages\Events\MessageSent;
use App\Resolvers\Inboxes\InboxResolver;

/**
 * Records an agent's message into an inbox a user is attached to as a post in the agent's activity, under the
 * inbox's label.
 */
final readonly class RecordAgentPost implements Listener
{
    public function __construct(private ActivityLog $activity) {}

    public function handle(MessageSent $fact): void
    {
        if (! $fact->sender->isAgent()) {
            return;
        }

        $hasUser = InboxMember::query()
            ->ofInbox($fact->inboxId)
            ->active()
            ->ofActorType(User::storedType())
            ->exists();

        if (! $hasUser) {
            return;
        }

        $inbox = InboxResolver::oneById($fact->inboxId)->resolve();
        $this->activity->record($fact->sender, ActivityType::Posted, $inbox->label);
    }
}
