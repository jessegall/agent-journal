<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Who may change a chat: its owner, the person it is for, or any member with full access when it has no owner.
 */
final class InboxPolicy
{
    /**
     * Whether the actor may read the chat.
     */
    public function view(Actor $actor, Inbox $inbox): bool
    {
        return Inbox::query()->whereKey($inbox->id)->visibleTo($actor)->exists();
    }

    /**
     * Whether the actor may write in the chat and share its files.
     */
    public function use(Actor $actor, Inbox $inbox): bool
    {
        return $inbox->mayWrite($actor->actorId());
    }

    /**
     * Whether the actor may leave the chat.
     */
    public function leave(Actor $actor, Inbox $inbox): bool
    {
        return $inbox->hasMember($actor);
    }

    /**
     * Whether the actor may change the chat's name, members and settings.
     */
    public function update(Actor $actor, Inbox $inbox): bool
    {
        return Inbox::query()->whereKey($inbox->id)->changeableBy($actor)->exists();
    }

    /**
     * Whether the actor may delete the chat.
     */
    public function delete(Actor $actor, Inbox $inbox): bool
    {
        return $this->update($actor, $inbox);
    }
}
