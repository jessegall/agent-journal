<?php

declare(strict_types=1);

namespace App\Bus\Routines\Exceptions;

use LogicException;

final class RoutineRegistrationInvalid extends LogicException
{
    public static function missing(string $key): self
    {
        return new self("No routine registration exists for {$key}.");
    }

    public static function repeated(string $key): self
    {
        return new self("A routine registration already exists for {$key}.");
    }
}
