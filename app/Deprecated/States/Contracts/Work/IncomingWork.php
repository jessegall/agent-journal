<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts\Work;

/**
 * Work a hook accepts before the agent's stack is restored, such as new instructions arriving. It runs again when a
 * hook is replayed, so it must change nothing the second time.
 *
 * @deprecated
 */
interface IncomingWork
{
    /**
     * Takes the work that came in onto the agent's stack.
     */
    public function accept(): void;
}
