<?php

declare(strict_types=1);

namespace App\Engine\Presence\Contracts;

use App\Engine\Presence;
use Illuminate\Container\Attributes\Bind;

/**
 * Reads whether actors count as online, for pages that show it.
 */
#[Bind(Presence\PresenceReader::class)]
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

    /**
     * Every actor that is online.
     *
     * @return list<string>
     */
    public function onlineActorIds(): array;
}
