<?php

declare(strict_types=1);

namespace App\Http\Layouts\Exceptions;

use LogicException;

final class WayLineMissing extends LogicException
{
    /**
     * Refuses a list page whose primary action has no line on its landing card.
     */
    public static function of(string $class): self
    {
        return new self("{$class} has a primary action and does not override wayLine().");
    }
}
