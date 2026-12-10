<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Exceptions;

use LogicException;

/**
 * @deprecated
 */
final class AssignmentProviderInvalid extends LogicException
{
    public static function forRecords(string $type, string $class): self
    {
        return new self("The provider {$class} of record type {$type} does not implement AssignableProvider.");
    }

    public static function forAssignees(string $type, string $class): self
    {
        return new self("The provider {$class} of assignee type {$type} does not implement AssigneeProvider.");
    }

    public static function forResolved(string $registeredClass, string $resolvedClass, string $contract): self
    {
        return new self(
            "The container builds {$resolvedClass} for {$registeredClass}, which does not implement {$contract}.",
        );
    }

    public static function forModel(string $type, string $model): self
    {
        return new self(
            "The record type {$type} is declared assignable, but its model {$model} does not implement Assignable.",
        );
    }
}
