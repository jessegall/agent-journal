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
     * Refuses the property, as no agent can be asked for its type.
     */
    public static function of(ReflectedProperty $property): self
    {
        return new self('A reply holds texts, whole numbers, switches and lists of texts or of a JournalDto, not '
            ."{$property->name()}.");
    }

    /**
     * Refuses a list that stands inside more lists than a reply may hold.
     */
    public static function tooDeep(ReflectedProperty $property, int $limit): self
    {
        return new self("A reply holds at most {$limit} lists inside each other, so not {$property->name()}.");
    }
}
