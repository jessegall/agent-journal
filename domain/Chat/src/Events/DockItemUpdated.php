<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * A docked card was pinned or unpinned.
 */
final readonly class DockItemUpdated implements DockItemEvent
{
    public function __construct(public string $inboxId, public string $dockItemId) {}
}
