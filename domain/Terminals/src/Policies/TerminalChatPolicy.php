<?php

declare(strict_types=1);

namespace Domain\Terminals\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Terminals\Models\TerminalChat;

/**
 * Who may change the chat of a terminal: the person whose terminal it is.
 */
final class TerminalChatPolicy
{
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
