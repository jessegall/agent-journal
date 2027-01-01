<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp\BooleanAnd;
use PhpParser\Node\Expr\BinaryOp\BooleanOr;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\NodeFinder;
use Tools\Refactoring\PHP\Support\ValueChangeReader;

/**
 * Reads the yes-or-no answers a method works out from the object's own state: a local named as a question (is, has,
 * can, should, was, does, needs) assigned two or more conditions joined with && or ||, at least one reading $this.
 */
final class StateQuestionReader
{
    /**
     * The start of a name that asks a question.
     */
    private const string QUESTION_NAME = '/^(is|has|can|should|was|does|needs)[A-Z]/';

    /**
     * Each such statement of the method whose answer still holds at every read of its local, with the local's name.
     *
     * @param  ClassMethod  $method
     * @return list<array{Expression, Assign, string}>
     */
    public static function questionsIn(ClassMethod $method): array
    {
        return array_values(array_filter(self::answersIn($method), static fn (array $answer): bool => ! ValueChangeReader::mayChange(
            $method,
            $answer[1],
            $answer[2],
        )));
    }

    /**
     * Each statement of the method that assigns such an answer to a local, with the local's name.
     *
     * @param  ClassMethod  $method
     * @return list<array{Expression, Assign, string}>
     */
    public static function answersIn(ClassMethod $method): array
    {
        $found = [];

        foreach (new NodeFinder()->findInstanceOf($method->stmts ?? [], Expression::class) as $statement) {
            $assign = $statement->expr;

            $name = $assign instanceof Assign && $assign->var instanceof Variable && is_string($assign->var->name)
                ? $assign->var->name
                : '';

            $isJoined = $assign instanceof Assign
                && ($assign->expr instanceof BooleanAnd || $assign->expr instanceof BooleanOr);

            if ($isJoined && preg_match(self::QUESTION_NAME, $name) === 1 && self::readsThis($assign->expr)) {
                $found[] = [$statement, $assign, $name];
            }
        }

        return $found;
    }

    /**
     * Whether the expression reads the object itself.
     */
    private static function readsThis(Node $expression): bool
    {
        return new NodeFinder()->findFirst($expression, static fn (Node $node): bool => $node instanceof Variable && $node->name === 'this') !== null;
    }
}
