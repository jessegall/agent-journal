<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\Option;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BinaryOp\Coalesce;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Support\NodeComparer;

/**
 * Says what a read of a value that may be null becomes once the value is an Option: a comparison with null asks the
 * Option, a fallback is given to it, a read behind such a comparison takes the value out, and any other read gives the
 * value or null.
 */
final readonly class NullReadPlanner
{
    /**
     * The method of an Option that gives its value, or the fallback when it is empty.
     */
    private const string OR_ELSE = 'getOrElse';

    /**
     * The makers of an Option that take the value it holds.
     */
    private const array OPTION_METHODS = ['fromValue', 'ensure'];

    /**
     * What takes the place of the read, or of the expression around it.
     */
    public static function replacementOf(Expr $read): NodeReplacement
    {
        $parentOld = $read->getAttribute('parent');

        if (self::isNullTest($parentOld, $read, Identical::class)) {
            return new NodeReplacement($parentOld, self::call($read, 'isEmpty'));
        }

        if (self::isNullTest($parentOld, $read, NotIdentical::class)) {
            return new NodeReplacement($parentOld, self::call($read, 'isDefined'));
        }

        if ($parentOld instanceof Coalesce && $parentOld->left === $read && ! self::isNull($parentOld->right)) {
            return new NodeReplacement($parentOld, self::fallbackOf($read, $parentOld->right));
        }

        if (self::isGuarded($read)) {
            return new NodeReplacement($read, self::call($read, 'get'));
        }

        $callOld = $parentOld instanceof Arg ? $parentOld->getAttribute('parent') : null;

        if ($callOld instanceof StaticCall && self::createsOption($callOld)) {
            return new NodeReplacement($callOld, $read);
        }

        return new NodeReplacement($read, self::orNull($read));
    }

    /**
     * Whether the expression gives the value of an Option, or null for none.
     *
     * @param  Node  $expression
     *
     * @phpstan-assert-if-true MethodCall $expression
     *
     * @return bool
     */
    public static function isOrNull(Node $expression): bool
    {
        $isOrElse = $expression instanceof MethodCall && $expression->name instanceof Identifier
            && $expression->name->toString() === self::OR_ELSE && count($expression->args) === 1;

        return $isOrElse && $expression->args[0] instanceof Arg && self::isNull($expression->args[0]->value);
    }

    /**
     * Whether the expression is null as the code writes it.
     */
    public static function isNull(Expr $expression): bool
    {
        return $expression instanceof ConstFetch && $expression->name->toLowerString() === 'null';
    }

    /**
     * Whether the call makes an Option of one value.
     */
    public static function createsOption(StaticCall $call): bool
    {
        $isOptionMethod = $call->name instanceof Identifier && in_array($call->name->toString(), self::OPTION_METHODS, true);
        $isOption = $call->class instanceof Name && $call->class->getLast() === class_basename(Option::class);

        return $isOptionMethod && $isOption && count($call->args) === 1;
    }

    /**
     * Whether a comparison with null lets the read run only when the value is there.
     */
    private static function isGuarded(Expr $read): bool
    {
        $guards = new PresenceGuardReader(
            static fn (BinaryOp $test): bool => self::comparesWithNull($test, $read, NotIdentical::class),
            static fn (BinaryOp $test): bool => self::comparesWithNull($test, $read, Identical::class),
        );

        return $guards->isGuarded($read);
    }

    /**
     * Whether the node compares the read itself with null.
     *
     * @param  Node|null  $node
     * @param  Expr  $read
     * @param  class-string<BinaryOp>  $operator
     * @return bool
     */
    private static function isNullTest(Node|null $node, Expr $read, string $operator): bool
    {
        return $node instanceof $operator && ($node->left === $read || $node->right === $read) && self::comparesWithNull($node, $read, $operator);
    }

    /**
     * Whether the comparison is of the operator and compares the same expression as the read with null.
     *
     * @param  BinaryOp  $comparison
     * @param  Expr  $read
     * @param  class-string<BinaryOp>  $operator
     * @return bool
     */
    private static function comparesWithNull(BinaryOp $comparison, Expr $read, string $operator): bool
    {
        if (! $comparison instanceof $operator) {
            return false;
        }

        $isLeft = self::isNull($comparison->right) && NodeComparer::isSame($comparison->left, $read);

        return $isLeft || (self::isNull($comparison->left) && NodeComparer::isSame($comparison->right, $read));
    }

    /**
     * The value of the Option or the fallback: an exception is thrown, and a fallback that does work runs only when it
     * is needed.
     */
    private static function fallbackOf(Expr $read, Expr $fallback): MethodCall
    {
        if ($fallback instanceof Throw_) {
            return self::call($read, 'getOrThrow', $fallback->expr);
        }

        $value = OptionNodeBuilder::lazyValueOf($fallback);
        $method = $value instanceof ArrowFunction && $value !== $fallback ? 'getOrCall' : self::OR_ELSE;

        return self::call($read, $method, $value);
    }

    /**
     * The value of the Option, or null for none.
     */
    private static function orNull(Expr $read): MethodCall
    {
        return self::call($read, self::OR_ELSE, new ConstFetch(new Name('null')));
    }

    /**
     * The call of the method on the Option.
     */
    private static function call(Expr $option, string $method, Expr ...$arguments): MethodCall
    {
        return new MethodCall($option, new Identifier($method), array_map(static fn (Expr $value): Arg => new Arg($value), array_values($arguments)));
    }
}
