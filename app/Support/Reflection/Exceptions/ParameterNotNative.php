<?php

declare(strict_types=1);

namespace App\Support\Reflection\Exceptions;

use LogicException;

/**
 * The container handed a contextual attribute something other than the native parameter it marks.
 *
 * @deprecated
 */
final class ParameterNotNative extends LogicException
{
    public static function of(object $parameter): self
    {
        $type = $parameter::class;

        return new self("The container handed the attribute a {$type}, not the native parameter it marks.");
    }
}
