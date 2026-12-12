<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\MoveClasses\Harbour;

/**
 * The captain of a ship.
 */
final class Captain
{
    /**
     * A new ship with this captain.
     */
    public function ship(): Ship
    {
        return new Ship($this);
    }
}
