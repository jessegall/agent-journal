<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * A docked card was closed.
 */
final readonly class DockItemClosed implements DockItemEvent
{
    public function __construct(public string $inboxId, public string $dockItemId) {}
}
