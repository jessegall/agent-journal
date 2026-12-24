<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Who may change a chat: its owner, the person it is for. A chat without an owner keeps the old rule, any member with
 * full access.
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
     * Whether the actor may change the chat's name, members and settings.
     */
    public function update(Actor $actor, Inbox $inbox): bool
    {
        return $inbox->owner_actor_id
            ->map(static fn (string $ownerId): bool => $ownerId === $actor->actorId())
            ->getOrCall(static fn (): bool => $inbox->mayWrite($actor->actorId()));
    }

    /**
     * Whether the actor may delete the chat.
     */
    public function delete(Actor $actor, Inbox $inbox): bool
    {
        return $this->update($actor, $inbox);
    }
}
