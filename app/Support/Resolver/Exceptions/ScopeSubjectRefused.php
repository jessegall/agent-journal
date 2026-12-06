<?php

declare(strict_types=1);

namespace App\Support\Resolver\Exceptions;

use LogicException;

/**
 * A named scope needs the signed-in actor to be of one type, such as a user, and the entry is signed in as another.
 */
final class ScopeSubjectRefused extends LogicException
{
    public static function expected(string $type): self
    {
        return new self('This read needs the signed-in actor to be a '.class_basename($type).'.');
    }
}
