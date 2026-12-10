<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Exceptions;

use RuntimeException;
use Throwable;

/**
 * @deprecated
 */
final class CommandDeclarationInvalid extends RuntimeException
{
    public static function for(string $class, string $problem): self
    {
        return new self("{$class} is not a valid command or handler: {$problem}.");
    }

    public static function ruleUnreadable(string $class, string $property, Throwable $failure): self
    {
        $problem = "{$property} has a validation attribute that cannot be turned into a rule: {$failure->getMessage()}";

        return new self("{$class} is not a valid command or handler: {$problem}.", previous: $failure);
    }
}
