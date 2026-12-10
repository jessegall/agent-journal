<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Exceptions;

use LogicException;

/**
 * A scope cannot restrict a read: the model declares no predicate of the scope's name, or the scope needs arguments it
 * was not given by its class name.
 *
 * @deprecated
 */
final class ScopeRefused extends LogicException
{
    public static function unsupported(string $model, string $scope, string $predicate): self
    {
        return new self(class_basename($model).' cannot be read under '.class_basename($scope).": it declares no {$predicate} scope.");
    }

    public static function needsArguments(string $scope): self
    {
        return new self(class_basename($scope).' takes arguments, so it is given as an object, never by its class name.');
    }
}
