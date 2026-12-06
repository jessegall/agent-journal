<?php

declare(strict_types=1);

namespace App\Messages\Listeners;

use App\Access\Models\User;
use App\Actors\Enums\ActorAbility;
use App\Agents\Activity\Contracts\ActivityLog;
use App\Agents\Enums\ActivityType;
use App\Bus\Contracts\Events\Listener;
use App\Inboxes\Models\Inbox;
use App\Messages\Events\MessageSent;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Records an agent's message into an inbox a user is attached to as a post in the agent's activity, under the
 * inbox's label.
 */
final readonly class RecordAgentPost implements Listener
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private InboxMemberResolver $member,

        #[Resolver]
        private InboxResolver $inbox,

        // ----------[ Dependencies ]----------

        private ActivityLog $activity,

    ) {}

    public function handle(MessageSent $fact): void
    {
        if (! ActorAbility::WorksInSessions->isHeldBy($fact->sender)) {
            return;
        }

        $hasUser = $this->member->hasActiveUserIn($fact->inboxId)->resolve();

        if (! $hasUser) {
            return;
        }

        $inbox = $this->inbox->one($fact->inboxId)->resolve();
        $this->activity->record($fact->sender, ActivityType::Posted, $inbox->label);
    }
}
