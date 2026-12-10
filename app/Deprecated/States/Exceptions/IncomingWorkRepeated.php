<?php

declare(strict_types=1);

namespace App\Deprecated\States\Exceptions;

use LogicException;

/**
 * @deprecated
 */
final class IncomingWorkRepeated extends LogicException
{
    public static function forWork(string $class): self
    {
        return new self("The incoming work {$class} is registered twice; register it once.");
    }
}
