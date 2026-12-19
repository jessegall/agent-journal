<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\EnumCase;
use Tests\Architecture\Support\EnumColumnValueReader;

/**
 * Finds the case of an enum that a stored value stands for.
 */
final class EnumCaseFinder
{
    /**
     * The case of Enum::Case->value, or the case whose stored value is the literal; none for any other value.
     */
    public static function caseFor(Expr $value, Enum_ $enum): ClassConstFetch|null
    {
        $named = EnumColumnValueReader::caseOf($value);

        if ($named !== null) {
            return $named;
        }

        if (! self::isLiteral($value)) {
            return null;
        }

        foreach ($enum->stmts as $statement) {
            if ($statement instanceof EnumCase && self::isLiteral($statement->expr) && $statement->expr->value === $value->value) {
                return new ClassConstFetch(new Name((string) $enum->name), $statement->name);
            }
        }

        return null;
    }

    /**
     * Whether the value is written as Enum::Case->value or as a literal.
     */
    public static function isStoredValue(Expr $value): bool
    {
        return self::isLiteral($value) || EnumColumnValueReader::caseOf($value) !== null;
    }

    /**
     * Whether the value is a text or a number written out.
     *
     * @param  Expr|null  $value
     * @return bool
     *
     * @phpstan-assert-if-true String_|Int_ $value
     */
    private static function isLiteral(Expr|null $value = null): bool
    {
        return $value instanceof String_ || $value instanceof Int_;
    }
}
