<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\MoveClasses;

use Tests\Fixtures\RefactorTools\MoveClasses\Papers\Ticket;

/**
 * Names a ticket, which is gone.
 */
final class Gate
{
    /**
     * Whether the gate takes it.
     */
    public function takes(object $given): bool
    {
        return $given instanceof Ticket;
    }
}
