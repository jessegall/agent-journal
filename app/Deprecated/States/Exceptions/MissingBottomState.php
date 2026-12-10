<?php

declare(strict_types=1);

namespace App\Deprecated\States\Exceptions;

use LogicException;

/**
 * @deprecated
 */
final class MissingBottomState extends LogicException
{
    public static function for(string $hookMethod): self
    {
        return new self("The stack has no bottom state to answer {$hookMethod}.");
    }
}
