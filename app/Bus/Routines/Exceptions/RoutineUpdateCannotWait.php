<?php

declare(strict_types=1);

namespace App\Bus\Routines\Exceptions;

use LogicException;

final class RoutineUpdateCannotWait extends LogicException
{
    public static function forMethod(string $method): self
    {
        return new self("Routine update {$method} yields work that cannot complete during delivery.");
    }
}
