<?php

declare(strict_types=1);

namespace App\Support\Resolver\Exceptions;

use LogicException;

/**
 * A scope cannot restrict a subject's read: the subject does not implement the scope's contract, the scope needs
 * arguments it was not given by its class name, or a status or type is not the subject's own.
 */
final class ScopeRefused extends LogicException
{
    public static function unsupported(string $subject, string $scope, string $contract): self
    {
        return new self(class_basename($subject).' cannot be read under '.class_basename($scope).': it does not implement '.class_basename($contract).'.');
    }

    public static function needsArguments(string $scope): self
    {
        return new self(class_basename($scope).' takes arguments, so it is given as an object, never by its class name.');
    }

    public static function foreignValue(string $subject, string $value, string $expected): self
    {
        return new self(class_basename($subject).' reads '.class_basename($expected).', not '.class_basename($value).'.');
    }
}
