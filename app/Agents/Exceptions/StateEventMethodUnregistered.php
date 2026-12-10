<?php

declare(strict_types=1);

namespace App\Agents\Exceptions;

use App\States\Declarations\StateMethod;
use LogicException;

/**
 * @deprecated
 */
final class StateEventMethodUnregistered extends LogicException
{
    public static function for(string $event, StateMethod $method): self
    {
        return new self("{$method->stateClass}::{$method->name} is not registered for {$event}.");
    }
}
