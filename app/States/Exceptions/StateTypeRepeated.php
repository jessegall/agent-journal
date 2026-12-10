<?php

declare(strict_types=1);

namespace App\States\Exceptions;

use LogicException;

/**
 * @deprecated
 */
final class StateTypeRepeated extends LogicException
{
    public static function forKey(string $typeKey): self
    {
        return new self("The state type {$typeKey} is registered twice.");
    }
}
