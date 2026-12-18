<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr;
use PhpParser\Node\Scalar;

/**
 * Finds a literal that holds nothing: a blank text, zero, an empty list, true or false, or a new object made with no
 * values.
 */
final class EmptyLiteralReader
{
    /**
     * Whether the expression is such a literal.
     */
    public static function isEmptyLiteral(Expr $expression): bool
    {
        return match (true) {
            $expression instanceof Scalar\String_ => $expression->value === '',
            $expression instanceof Scalar\Int_ => $expression->value === 0,
            $expression instanceof Scalar\Float_ => $expression->value === 0.0,
            $expression instanceof Expr\Array_ => $expression->items === [],
            $expression instanceof Expr\ConstFetch => in_array($expression->name->toLowerString(), [
                'true',
                'false',
            ], true),
            $expression instanceof Expr\New_ => $expression->args === [],
            default => false,
        };
    }
}
