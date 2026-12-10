<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts;

use App\Deprecated\States\AgentState;
use App\Deprecated\States\Data\StackTarget;

/**
 * The one owner of an attempt's stack pushes, named by the attempt: it prepares each push on the target's working
 * stack and persists each changed stack once, as the last write of a finalizer pass.
 *
 * @deprecated
 */
interface StatePushOwner
{
    /**
     * Puts the state on the target's working stack, running its lifecycle moments now; the next push to the same
     * target builds on this one.
     */
    public function prepare(string $attempt, StackTarget $target, AgentState $state): void;

    /**
     * Saves the attempt's oldest prepared working stack, if one waits, and answers whether it saved one.
     */
    public function persistNext(string $attempt): bool;
}
