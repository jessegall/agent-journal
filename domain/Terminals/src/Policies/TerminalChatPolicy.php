<?php

declare(strict_types=1);

namespace Domain\Terminals\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Terminals\Models\TerminalChat;

/**
 * Who may read the chat of a terminal and change it: who sees its chat reads it, the person whose terminal it is changes
 * it.
 */
final readonly class TerminalChatPolicy
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Whether the actor may see the chat of the terminal.
     */
    public function view(Actor $actor, TerminalChat $chat): bool
    {
        return $this->inboxes->exists(InboxFilters::visibleTo($actor)->only($chat->inbox_id));
    }

    /**
     * Whether the actor may let another terminal go on with the chat.
     */
    public function update(Actor $actor, TerminalChat $chat): bool
    {
        return $chat->owner_id === $actor->actorId();
    }

    /**
     * Whether the actor may take the agent out of the terminal.
     */
    public function delete(Actor $actor, TerminalChat $chat): bool
    {
        return $this->update($actor, $chat);
    }
}
