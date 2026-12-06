<?php

declare(strict_types=1);

namespace App\Bus\Routines\Exceptions;

use LogicException;

final class RoutineRunMissing extends LogicException
{
    public static function forClass(string $routine): self
    {
        return new self("Routine {$routine} must declare a public instance run method.");
    }
}
