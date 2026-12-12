<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Param;

/**
 * The question the name rules and the member rename ask of a constructor parameter.
 */
final class PromotedParameterReader
{
    /**
     * Whether the constructor parameter is promoted to a property, with a plain variable name.
     */
    public static function isPromoted(Param $parameter): bool
    {
        return $parameter->flags !== 0 && $parameter->var instanceof Variable && is_string($parameter->var->name);
    }
}
