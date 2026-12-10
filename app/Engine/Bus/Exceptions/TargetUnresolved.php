<?php

declare(strict_types=1);

namespace App\Engine\Bus\Exceptions;

use LogicException;

/**
 * A command's target cannot be bound: a child without a root target, a target of an unknown kind, or a handle()
 * parameter the bus does not know how to fill.
 */
final class TargetUnresolved extends LogicException
{
    public static function childWithoutRoot(string $command, string $property): self
    {
        return new self("{$command}::\${$property} names a child, but the command targets no root to find it under.");
    }

    public static function unknownKind(string $command, string $property, string $class): self
    {
        return new self("{$command}::\${$property} targets {$class}, which is neither a root model nor an actor.");
    }

    public static function unboundParameter(string $handler, string $parameter): self
    {
        return new self("{$handler}::handle() asks for \${$parameter}, which no target, Data, actor or command fills.");
    }
}
