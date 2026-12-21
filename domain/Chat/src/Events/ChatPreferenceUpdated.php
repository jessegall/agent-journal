<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * The actor's tab or favorite in a chat changed.
 */
abstract readonly class ChatPreferenceUpdated implements ChatPreferenceEvent
{
    public function __construct(public string $inboxId, public string $actorId) {}
}
