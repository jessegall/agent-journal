<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use Tests\Architecture\Support\BlankStringReader;

/**
 * A comparison of a value with a blank string, and the question an Option answers in its place: whether it is empty,
 * or whether it holds a text.
 */
final class BlankComparison
{
    /**
     * The comparisons that hold when the text is blank.
     */
    public const array EMPTY_TESTS = [
        BinaryOp\Identical::class,
        BinaryOp\Equal::class,
    ];

    /**
     * The comparisons that hold when the text has something in it.
     */
    public const array DEFINED_TESTS = [
        BinaryOp\NotIdentical::class,
        BinaryOp\NotEqual::class,
    ];

    /**
     * The value the comparison compares with a blank string, none for any other comparison or node.
     */
    public static function subjectOf(Expr $comparison): Expr|null
    {
        $isTest = self::isOneOf($comparison, self::EMPTY_TESTS) || self::isOneOf($comparison, self::DEFINED_TESTS);

        if (! $isTest) {
            return null;
        }

        /** @var BinaryOp $comparison */
        return match (true) {
            BlankStringReader::isBlank($comparison->right) && ! BlankStringReader::isBlank($comparison->left) => $comparison->left,
            BlankStringReader::isBlank($comparison->left) && ! BlankStringReader::isBlank($comparison->right) => $comparison->right,
            default => null,
        };
    }

    /**
     * Whether the comparison holds when the text is blank.
     */
    public static function isEmptyTest(Expr $comparison): bool
    {
        return self::isOneOf($comparison, self::EMPTY_TESTS);
    }

    /**
     * The question the Option answers in place of the comparison: whether it is empty, or whether it holds a text.
     */
    public static function questionOf(Expr $option, Expr $comparison): MethodCall
    {
        $question = self::isEmptyTest($comparison) ? 'isEmpty' : 'isDefined';

        return new MethodCall($option, new Identifier($question));
    }

    /**
     * Whether the node is of one of the comparison classes.
     *
     * @param  Expr  $node
     * @param  list<class-string<BinaryOp>>  $tests
     * @return bool
     */
    public static function isOneOf(Expr $node, array $tests): bool
    {
        foreach ($tests as $test) {
            if ($node instanceof $test) {
                return true;
            }
        }

        return false;
    }
}
