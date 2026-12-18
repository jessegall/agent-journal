<?php

declare(strict_types=1);

namespace App\Engine\Presence;

use App\Engine\Presence\Models\ActorPresence;

/**
 * Reads whether actors count as online, for pages that show it.
 */
final readonly class PresenceReader
{
    /**
     * Whether the actor is online; an actor that never gave a sign is offline.
     */
    public function isOnline(string $actorId): bool
    {
        $presence = ActorPresence::query()->forActor($actorId)->option();

        return $presence->map(static fn (ActorPresence $found): bool => $found->is_online)->getOrElse(false);
    }

    /**
     * The actors of the list that are online.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function onlineAmong(array $actorIds): array
    {
        return ActorPresence::query()->onlineActors($actorIds)->pluck('actor_id')->map(strval(...))->values()->all();
    }
}
