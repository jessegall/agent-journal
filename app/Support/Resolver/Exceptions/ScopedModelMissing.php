<?php

declare(strict_types=1);

namespace App\Support\Resolver\Exceptions;

use RuntimeException;

/**
 * A resolver that must find one record found none in its scope.
 */
final class ScopedModelMissing extends RuntimeException
{
    public static function for(string $model): self
    {
        return new self(class_basename($model).' has no record in this scope.');
    }
}
