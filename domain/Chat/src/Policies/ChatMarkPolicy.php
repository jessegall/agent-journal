<?php

declare(strict_types=1);

namespace Domain\Chat\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Chat\Models\ChatMark;

/**
 * A mark is taken away by its author alone.
 */
final class ChatMarkPolicy
{
    /**
     * Whether the actor may take the mark away.
     */
    public function delete(Actor $actor, ChatMark $mark): bool
    {
        return $mark->actor_id === $actor->actorId();
    }
}
