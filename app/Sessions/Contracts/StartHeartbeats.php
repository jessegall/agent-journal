<?php

declare(strict_types=1);

namespace App\Sessions\Contracts;

/**
 * What other Core areas use of the Agents area's StartHeartbeats.
 */
interface StartHeartbeats
{
    /**
     * Marks silent every active session whose last heartbeat, or whose start when it never heartbeat, is a presence window old.
     */
    public function markSilentStarts(): void;
}
