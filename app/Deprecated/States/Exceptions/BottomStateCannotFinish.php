<?php

declare(strict_types=1);

namespace App\Deprecated\States\Exceptions;

use LogicException;

/**
 * @deprecated
 */
final class BottomStateCannotFinish extends LogicException
{
    public static function for(string $stateType): self
    {
        return new self("The bottom state {$stateType} cannot finish or leave the stack.");
    }
}
