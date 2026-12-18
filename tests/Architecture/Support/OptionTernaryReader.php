<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use PhpOption;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Support\ScanCache\NodeIndex;
use Tools\Refactoring\PHP\Support\CodebaseTree;

/**
 * Reads a ternary whose one branch is a Some and whose other branch is a None, which one maker stands for.
 */
final class OptionTernaryReader
{
    /**
     * The classes of an Option that holds a value.
     */
    private const array SOME_CLASSES = [
        Some::class,
        PhpOption\Some::class,
    ];

    /**
     * The classes of an empty Option.
     */
    private const array NONE_CLASSES = [
        None::class,
        PhpOption\None::class,
    ];

    /**
     * Whether one branch of the ternary is a Some of a value and the other a None. A condition that checks the type of
     * the value is left out, as the type would be lost in the call of a maker.
     */
    public static function isOptionTernary(Ternary $ternary): bool
    {
        if ($ternary->if === null) {
            return false;
        }

        $isPair = self::isSomeThenNone($ternary->if, $ternary->else) || self::isSomeThenNone($ternary->else, $ternary->if);

        return $isPair && ! self::testsValueType($ternary);
    }

    /**
     * Whether the None is the branch the ternary gives while its condition holds.
     */
    public static function isNoneFirst(Ternary $ternary): bool
    {
        return $ternary->if !== null && self::isMadeOf($ternary->if, self::NONE_CLASSES);
    }

    /**
     * The value the Some of the ternary holds, whichever branch it is.
     *
     * @param  Ternary  $ternary
     * @return Option<Expr>
     */
    public static function heldValueOf(Ternary $ternary): Option
    {
        if (self::isNoneFirst($ternary)) {
            return self::valueOfSome($ternary->else);
        }

        return Option::fromValue($ternary->if)->flatMap(self::valueOfSome(...));
    }

    /**
     * Whether the condition tests the class of something the held value reads.
     */
    private static function testsValueType(Ternary $ternary): bool
    {
        $value = self::heldValueOf($ternary)->get();

        return array_any(
            NodeIndex::findInstanceOf($ternary->cond, Instanceof_::class),
            static fn (Instanceof_ $test): bool => self::reads($value, $test->expr),
        );
    }

    /**
     * Whether the read expression stands anywhere in the value.
     */
    private static function reads(Expr $value, Expr $read): bool
    {
        return NodeIndex::find($value, static fn (Node $node): bool => NodeComparer::isSame($node, $read)) !== [];
    }

    /**
     * Whether the first branch is a Some of a value and the second a None.
     */
    private static function isSomeThenNone(Expr $first, Expr $second): bool
    {
        return self::valueOfSome($first)->isDefined() && self::isMadeOf($second, self::NONE_CLASSES);
    }

    /**
     * The value a new Some() or a Some::create() holds; none for any other expression.
     *
     * @param  Expr  $made
     * @return Option<Expr>
     */
    private static function valueOfSome(Expr $made): Option
    {
        if (! self::isMadeOf($made, self::SOME_CLASSES)) {
            return new None();
        }

        /** @var New_|StaticCall $made */
        $argument = $made->args[0] ?? null;

        if (! $argument instanceof Arg) {
            return new None();
        }

        return new Some($argument->value);
    }

    /**
     * Whether the expression makes one of the classes, with new or create().
     *
     * @param  Expr  $made
     * @param  list<class-string>  $classes
     * @return bool
     */
    private static function isMadeOf(Expr $made, array $classes): bool
    {
        $isCreate = $made instanceof StaticCall && $made->name instanceof Identifier && $made->name->toString() === 'create';

        if (! $made instanceof New_ && ! $isCreate) {
            return false;
        }

        $class = $made->class;

        return $class instanceof Name && in_array(CodebaseTree::resolvedNameOf($class), $classes, true);
    }
}
