<?php

declare(strict_types=1);

namespace App\Stacks\References\Exceptions;

use App\Stacks\AgentState;
use App\Values\StackTarget;
use LogicException;

/**
 * An explicit activation that left its state without live work on the stack: a switched-off type, a run the
 * recipient no longer holds, or work already over. Thrown so the activation's transaction rolls back.
 */
final class ActivationDeclined extends LogicException
{
    public static function for(AgentState $state, StackTarget $target): self
    {
        $stack = $target->description();

        $stateClass = $state::class;

        return new self("The {$stateClass} state did not become live work on the stack of {$stack}.");
    }
}
