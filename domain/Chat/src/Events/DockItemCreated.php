<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * A record was docked in a chat, or came back to it.
 */
final readonly class DockItemCreated implements DockItemEvent
{
    public function __construct(public string $inboxId, public string $dockItemId) {}
}
