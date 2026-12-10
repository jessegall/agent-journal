<?php

declare(strict_types=1);

namespace App\Agents\References\Exceptions;

use App\States\AgentState;
use App\States\Data\StackTarget;
use LogicException;

/**
 * An explicit activation that left its state without live work on the stack: a switched-off type, a run the
 * recipient no longer holds, or work already over. Thrown so the activation's transaction rolls back.
 *
 * @deprecated
 */
final class ActivationRefused extends LogicException
{
    public static function for(AgentState $state, StackTarget $target): self
    {
        $stack = $target->description();

        $stateClass = $state::class;

        return new self("The {$stateClass} state did not become live work on the stack of {$stack}.");
    }
}
