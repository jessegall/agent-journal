<?php

declare(strict_types=1);

namespace App\Support\Resolver\Exceptions;

use RuntimeException;

/**
 * A resolver was asked to read records in a way their model does not accept, such as a scope that does not accept the model.
 */
final class RecordSelectionRefused extends RuntimeException
{
    public static function scopeNotAccepted(string $model, string $scope): self
    {
        return new self(class_basename($model).' does not accept the scope '.class_basename($scope).'.');
    }
}
