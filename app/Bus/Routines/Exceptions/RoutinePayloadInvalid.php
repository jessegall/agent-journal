<?php

declare(strict_types=1);

namespace App\Bus\Routines\Exceptions;

use UnexpectedValueException;

final class RoutinePayloadInvalid extends UnexpectedValueException
{
    public static function forType(string $type): self
    {
        return new self("The stored payload does not match {$type}.");
    }
}
