<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Inboxes\Models\Message;

/**
 * A message is changed and taken back by who wrote it alone.
 */
final class MessagePolicy
{
    /**
     * Whether the actor may change the words of the message.
     */
    public function update(Actor $actor, Message $message): bool
    {
        return $message->isWrittenBy($actor);
    }

    /**
     * Whether the actor may delete the message.
     */
    public function delete(Actor $actor, Message $message): bool
    {
        return $this->update($actor, $message);
    }
}
