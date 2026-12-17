<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States\Concerns;

use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;

/**
 * Lets a state go of what it keeps of an inbox that was deleted or that its agent left.
 */
trait ForgetsLeftInboxes
{
    /**
     * Lets go of what the state keeps of the inbox.
     */
    abstract private function forgetInbox(string $inboxId): void;

    /**
     * Lets go of what the state keeps of an inbox that was deleted.
     *
     * @param  InboxDeleted  $event
     * @return iterable<never>
     */
    public function onInboxDeleted(InboxDeleted $event): iterable
    {
        $this->forgetInbox($event->inboxId);

        return [];
    }

    /**
     * Lets go of what the state keeps of an inbox the agent left.
     *
     * @param  InboxMemberRemoved  $event
     * @return iterable<never>
     */
    public function onInboxMemberRemoved(InboxMemberRemoved $event): iterable
    {
        if ($event->memberId === $this->actorId) {
            $this->forgetInbox($event->inboxId);
        }

        return [];
    }
}
