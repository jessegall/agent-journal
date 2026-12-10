<?php

declare(strict_types=1);

namespace App\Engine\Reflection\Exceptions;

use LogicException;

/**
 * The container handed a contextual attribute something other than the native parameter it marks.
 */
final class ParameterNotNative extends LogicException
{
    /**
     * Refuses a parameter that is not PHP's own reflection of it.
     */
    public static function of(object $parameter): self
    {
        $type = $parameter::class;

        return new self("The container handed the attribute a {$type}, not the native parameter it marks.");
    }
}
