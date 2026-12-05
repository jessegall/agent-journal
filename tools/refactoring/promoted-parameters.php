<?php

declare(strict_types=1);

use PhpParser\Node;

/*
 * The question both name scripts in this folder ask of a constructor parameter.
 */

/**
 * Whether the constructor parameter is promoted to a property, with a plain variable name.
 */
function isPromoted(Node\Param $parameter): bool
{
    return $parameter->flags !== 0 && $parameter->var instanceof Node\Expr\Variable && is_string($parameter->var->name);
}
