<?php

declare(strict_types=1);

namespace App\Bus\Routines\Exceptions;

use LogicException;

final class RoutineSignatureInvalid extends LogicException
{
    public static function forMethod(string $class, string $method): self
    {
        return new self("The signature of {$class}::{$method} does not match its routine registration.");
    }
}
