<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BinaryOp\Coalesce;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\Match_;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\MatchArm;
use PhpParser\Node\NullableType;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt\Catch_;
use PhpParser\Node\UnionType;
use Tests\Architecture\Support\DeclaredTypeReader;

/**
 * Builds the Option a value that may be null becomes.
 */
final class NullValueBuilder
{
    /**
     * The static methods that always give an object of their class.
     */
    private const array MAKERS = [
        'from',
        'of',
    ];

    /**
     * The Option of the value: new None() for null, the Option itself for its value or null, an Option per branch of a
     * ternary or a match, new Some() of a value that is always there, and else Option::fromValue().
     */
    public static function optionOf(Expr $value): Expr
    {
        return match (true) {
            NullReadPlanner::isNull($value) => OptionNodeBuilder::none(),
            NullReadPlanner::isOrNull($value) => $value->var,
            $value instanceof Ternary && $value->if !== null => new Ternary(
                $value->cond,
                self::optionOf($value->if),
                self::optionOf($value->else),
            ),
            $value instanceof Match_ => new Match_($value->cond, array_map(self::armOf(...), $value->arms)),
            $value instanceof Throw_ => $value,
            self::isAlwaysThere($value) => OptionNodeBuilder::some($value),
            default => OptionNodeBuilder::fromValue($value),
        };
    }

    /**
     * The arm with the Option of its value.
     */
    private static function armOf(MatchArm $arm): MatchArm
    {
        return new MatchArm($arm->conds, self::optionOf($arm->body));
    }

    /**
     * Whether the value can never be null as the code writes it.
     */
    private static function isAlwaysThere(Expr $value): bool
    {
        if ($value instanceof Variable) {
            return self::isSureParameter($value) || self::isCaught($value);
        }

        if ($value instanceof StaticCall) {
            return $value->name instanceof Identifier && in_array($value->name->toString(), self::MAKERS, true);
        }

        return $value instanceof Scalar || $value instanceof Array_ || $value instanceof New_ || ($value instanceof BinaryOp && ! $value instanceof Coalesce)
            || $value instanceof ClassConstFetch || $value instanceof ConstFetch || $value instanceof Closure
            || $value instanceof ArrowFunction;
    }

    /**
     * Whether the variable is the exception of a catch around it.
     */
    private static function isCaught(Variable $variable): bool
    {
        $catch = DeclaredTypeReader::enclosing($variable, Catch_::class);

        return $catch !== null && $catch->var instanceof Variable && $catch->var->name === $variable->name;
    }

    /**
     * Whether the variable is a parameter of its function whose type has no null.
     */
    private static function isSureParameter(Variable $variable): bool
    {
        foreach (TreeMethod::functionOf($variable)?->getParams() ?? [] as $parameter) {
            $isSame = $parameter->var instanceof Variable && $parameter->var->name === $variable->name;

            if ($isSame) {
                return $parameter->type !== null && ! $parameter->type instanceof NullableType && ! self::joinsNull($parameter->type);
            }
        }

        return false;
    }

    /**
     * Whether the type is a union with null.
     */
    private static function joinsNull(Node $type): bool
    {
        return $type instanceof UnionType && array_any($type->types, static fn (Node $joined): bool => $joined instanceof Identifier && $joined->toLowerString() === 'null');
    }
}
