<?php

declare(strict_types=1);

namespace App\Deprecated\States\Exceptions;

use LogicException;

/**
 * @deprecated
 */
final class InvalidBehaviourList extends LogicException
{
    public static function for(string $state): self
    {
        return new self("{$state} must declare a list of fresh Behavior objects.");
    }
}
