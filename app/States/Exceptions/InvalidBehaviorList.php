<?php

declare(strict_types=1);

namespace App\States\Exceptions;

use LogicException;

final class InvalidBehaviorList extends LogicException
{
    public static function for(string $state): self
    {
        return new self("{$state} must declare a list of fresh Behavior objects.");
    }
}
