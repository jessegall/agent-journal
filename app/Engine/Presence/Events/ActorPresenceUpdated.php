<?php

declare(strict_types=1);

namespace App\Engine\Presence\Events;

/**
 * An actor came online after a sign, or went offline after no sign for a while.
 */
final readonly class ActorPresenceUpdated implements PresenceEvent
{
    public function __construct(public string $actorId, public bool $isOnline) {}
}
