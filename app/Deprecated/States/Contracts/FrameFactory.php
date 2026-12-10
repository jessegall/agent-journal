<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts;

use App\Deprecated\States\AgentState;
use App\Deprecated\States\Frames\Frame;

/**
 * Wraps a new state in the frame it is pushed as, under a new frame id, with its registered state type.
 *
 * @deprecated
 */
interface FrameFactory
{
    /**
     * A new frame for the pushed state, of the one type registered for its class, which says whether it runs now.
     */
    public function frameOf(AgentState $state): Frame;
}
