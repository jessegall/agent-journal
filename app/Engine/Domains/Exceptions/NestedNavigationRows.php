<?php

declare(strict_types=1);

namespace App\Engine\Domains\Exceptions;

use InvalidArgumentException;

/**
 * Thrown when a navigation row holds rows that hold rows of their own.
 */
final class NestedNavigationRows extends InvalidArgumentException
{
    /**
     * Rows of two levels under the row of the label.
     *
     * @param  string  $label
     * @return self
     */
    public static function under(string $label): self
    {
        return new self("The rows under {$label} hold rows of their own: one level is all.");
    }
}
