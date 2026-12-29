<?php

declare(strict_types=1);

namespace App\Http\Exceptions;

use LogicException;

/**
 * A creation form that cannot be sent as it is built.
 */
final class CreationFormRefused extends LogicException
{
    /**
     * A field named as something the form of the browser keeps for itself, whose value would never be sent.
     */
    public static function reservedName(string $name): self
    {
        return new self("The form of the browser keeps the name {$name} for itself: give the field another name.");
    }
}
