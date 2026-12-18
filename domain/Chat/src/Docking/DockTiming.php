<?php

declare(strict_types=1);

namespace Domain\Chat\Docking;

use Domain\Chat\Docking\Contracts\Dockable;
use Domain\Chat\Docking\Contracts\TimedDockable;

/**
 * When a record is docked: at once, unless the record names a wait of its own.
 */
final readonly class DockTiming
{
    public function __construct(private Dockable $dockable) {}

    /**
     * Whether the record is offered to the dock now.
     */
    public function isReady(): bool
    {
        return ! $this->dockable instanceof TimedDockable || $this->dockable->isReadyToDock();
    }

    /**
     * The seconds to wait before the record is offered to the dock.
     */
    public function delaySeconds(): int
    {
        if ($this->dockable instanceof TimedDockable) {
            return $this->dockable->dockDelaySeconds();
        }

        return 0;
    }
}
