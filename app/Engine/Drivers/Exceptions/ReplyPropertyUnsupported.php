<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Exceptions;

use App\Engine\Reflection\ReflectedProperty;
use LogicException;

/**
 * A disposable agent's reply has a property of a type no agent can fill in.
 */
final class ReplyPropertyUnsupported extends LogicException
{
    /**
     * Refuses the property, as a reply holds texts, whole numbers and switches.
     */
    public static function of(ReflectedProperty $property): self
    {
        return new self("A reply holds texts, whole numbers and switches, not {$property->name()}.");
    }
}
