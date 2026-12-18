<?php

declare(strict_types=1);

namespace App\Engine\Options\Exceptions;

use LogicException;

/**
 * Refuses to clear an Option that was not read from a model column.
 */
final class OptionUnbound extends LogicException
{
    /**
     * The refusal of clear() on an Option made outside a model column.
     */
    public static function cannotClear(): self
    {
        return new self('Only an Option read from a model column can be cleared.');
    }
}
