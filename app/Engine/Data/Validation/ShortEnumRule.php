<?php

declare(strict_types=1);

namespace App\Engine\Data\Validation;

use Illuminate\Validation\Rules\Enum;
use Override;

/**
 * The rule that a value is one of an enum, which reads as the name of the enum. Laravel compares every rule with some
 * forty words as text, and its own rule writes out all the values for each of them.
 */
final class ShortEnumRule extends Enum
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function __toString(): string
    {
        return "enum:{$this->type}";
    }
}
