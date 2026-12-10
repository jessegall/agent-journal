<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts\Work;

/**
 * A state whose work can end. A finished frame stays stored but a walk passes over it, as if it were transparent; it
 * leaves only when an explicit pop exposes it at the top. A state without it, such as a base state, never finishes.
 *
 * @deprecated
 */
interface FinishingState
{
    /**
     * Whether the work this state stands for is done.
     */
    public function isFinished(): bool;
}
