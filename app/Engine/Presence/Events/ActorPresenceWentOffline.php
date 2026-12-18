<?php

declare(strict_types=1);

namespace App\Engine\Presence\Events;

/**
 * Raised when the actor presence went offline.
 */
final readonly class ActorPresenceWentOffline extends ActorPresenceUpdated {}
