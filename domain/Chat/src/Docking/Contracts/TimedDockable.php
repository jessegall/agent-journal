<?php

declare(strict_types=1);

namespace Domain\Chat\Docking\Contracts;

/**
 * A record that may have to wait before it is docked, such as a command that shows once it has run a while.
 */
interface TimedDockable extends Dockable
{
    /**
     * The seconds to wait before the record is offered to the dock; 0 offers it at once.
     */
    public function dockDelaySeconds(): int;

    /**
     * Whether the record is offered to the dock now.
     */
    public function isReadyToDock(): bool;
}
