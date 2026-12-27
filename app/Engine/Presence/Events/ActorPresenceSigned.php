<?php

declare(strict_types=1);

namespace App\Engine\Presence\Events;

/**
 * Raised when the presence of an actor was signed.
 */
final readonly class ActorPresenceSigned extends ActorPresenceUpdated {}
