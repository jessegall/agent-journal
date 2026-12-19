<?php

declare(strict_types=1);

namespace App\Engine\Presence\Contracts;

/**
 * Reads whether actors count as online, for pages that show it.
 */
interface PresenceReader
{
    /**
     * Whether the actor is online; an actor that never gave a sign is offline.
     */
    public function isOnline(string $actorId): bool;

    /**
     * The actors of the list that are online.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function onlineAmong(array $actorIds): array;
}
