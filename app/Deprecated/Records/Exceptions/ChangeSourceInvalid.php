<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Exceptions;

use LogicException;

/**
 * A change source registered twice.
 *
 * @deprecated
 */
final class ChangeSourceInvalid extends LogicException
{
    public static function repeated(string $source): self
    {
        return new self("{$source} is registered as a change source twice.");
    }
}
