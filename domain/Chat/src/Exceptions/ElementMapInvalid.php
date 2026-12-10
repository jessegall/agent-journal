<?php

declare(strict_types=1);

namespace Domain\Chat\Exceptions;

use LogicException;

/**
 * The map of elements to wire types names a class or a type twice, or leaves a element out.
 *
 * @deprecated
 */
final class ElementMapInvalid extends LogicException
{
    public static function repeatedClass(string $class): self
    {
        return new self("{$class} is mapped twice.");
    }

    public static function repeatedType(string $type): self
    {
        return new self("Two elements are written as {$type}.");
    }

    public static function unmappedClass(string $class): self
    {
        return new self("{$class} has no wire mapping.");
    }

    public static function unmappedType(string $type): self
    {
        return new self("No element is written as {$type}.");
    }
}
