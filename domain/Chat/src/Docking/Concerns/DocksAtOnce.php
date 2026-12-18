<?php

declare(strict_types=1);

namespace Domain\Chat\Docking\Concerns;

/**
 * A record that is ready for the dock from the start.
 */
trait DocksAtOnce
{
    /**
     * No seconds to wait before the record is docked.
     */
    public function dockDelaySeconds(): int
    {
        return 0;
    }
}
