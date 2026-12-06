<?php

declare(strict_types=1);

namespace App\Bus\Routines\Exceptions;

use Throwable;
use UnexpectedValueException;

final class RoutinePayloadInvalid extends UnexpectedValueException
{
    public static function forType(string $type, Throwable|null $cause = null): self
    {
        return new self("The stored payload does not match {$type}.", previous: $cause);
    }
}
