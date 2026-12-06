<?php

declare(strict_types=1);

namespace App\Bus\Routines\Exceptions;

use RuntimeException;

final class RoutineTimedOut extends RuntimeException
{
    public static function forEntry(string $id): self
    {
        return new self("Routine entry {$id} reached its deadline.");
    }
}
