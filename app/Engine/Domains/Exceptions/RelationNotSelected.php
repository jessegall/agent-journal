<?php

declare(strict_types=1);

namespace App\Engine\Domains\Exceptions;

use LogicException;

/**
 * Thrown when code reads a fact of an API record that its filters did not select.
 */
final class RelationNotSelected extends LogicException
{
    /**
     * The read did not select the fact with the name.
     */
    public static function named(string $fact): self
    {
        return new self("{$fact} was not selected. Add it to the filters of the read.");
    }
}
