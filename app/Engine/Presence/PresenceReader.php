<?php

declare(strict_types=1);

namespace App\Engine\Presence;

use App\Engine\Presence\Models\ActorPresence;
use Override;

/**
 * Reads whether actors count as online, for pages that show it.
 */
final readonly class PresenceReader implements Contracts\PresenceReader
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isOnline(string $actorId): bool
    {
        $presence = ActorPresence::query()->forActor($actorId)->option();

        return $presence->map(static fn (ActorPresence $found): bool => $found->is_online)->getOrElse(false);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function onlineAmong(array $actorIds): array
    {
        return ActorPresence::query()->onlineActors($actorIds)->pluck('actor_id')->map(strval(...))->values()->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function onlineActorIds(): array
    {
        return ActorPresence::query()->online()->textsOf('actor_id');
    }
}
