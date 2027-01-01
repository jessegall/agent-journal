<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;

/**
 * Says whether anything between a local's assignment and its reads can change what the assigned expression reads, so
 * a tool never asks it again at a read; in doubt the answer is yes. It needs file positions, never parents.
 */
final class ValueChangeReader
{
    /**
     * Whether an expression inside its statement may run never, later or more than once.
     */
    public static function mayBeSkipped(Node $expression, Node $statement): bool
    {
        $child = $expression;

        while ($child !== $statement) {
            $node = $child->getAttribute('parent');

            if (! $node instanceof Node) {
                return false;
            }

            if (self::runsApart($node, $child)) {
                return true;
            }

            $child = $node;
        }

        return false;
    }

    /**
     * Whether the node decides if, when or how often its child runs.
     */
    private static function runsApart(Node $node, Node $child): bool
    {
        return match (true) {
            $node instanceof Expr\Ternary, $node instanceof Expr\Match_ => $child !== $node->cond,
            $node instanceof Expr\BinaryOp\BooleanAnd, $node instanceof Expr\BinaryOp\BooleanOr,
            $node instanceof Expr\BinaryOp\LogicalAnd, $node instanceof Expr\BinaryOp\LogicalOr,
            $node instanceof Expr\BinaryOp\Coalesce => $child === $node->right,
            $node instanceof Expr\Closure, $node instanceof Expr\ArrowFunction => true,
            $node instanceof Stmt\If_, $node instanceof Stmt\Switch_ => $child !== $node->cond,
            $node instanceof Stmt\Foreach_ => $child !== $node->expr,
            $node instanceof Stmt\For_ => ! in_array($child, $node->init, true),
            $node instanceof Stmt\While_, $node instanceof Stmt\Do_, $node instanceof Stmt\TryCatch => true,
            default => false,
        };
    }

    /**
     * Whether code between two positions can change a value read by the expression.
     */
    public static function changesBetween(Node $scope, Expr $expression, int $start, int $end): bool
    {
        $watched = self::variablesOf($expression);

        return new NodeFinder()->findFirst($scope, static fn (Node $node): bool => $node->getStartFilePos() >= $start && $node->getEndFilePos() < $end
            && self::changes($node, $watched)) !== null;
    }

    /**
     * Whether what the statements do before they reach the use can change a value read by the expression. It goes by the
     * order the statements run in now, so a value written after the use by an earlier step does not count.
     *
     * @param  list<Stmt>  $statements
     */
    public static function changesBefore(array $statements, Node $use, Expr $expression): bool
    {
        $watched = self::variablesOf($expression);
        $around = [];

        for ($node = $use->getAttribute('parent'); $node instanceof Node; $node = $node->getAttribute('parent')) {
            $around[] = $node;
        }

        foreach (new NodeFinder()->find($statements, static fn (): bool => true) as $node) {
            if ($node === $use) {
                return false;
            }

            if (! in_array($node, $around, true) && self::changes($node, $watched)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The name of a method that answers yes or no, which changes nothing when it is asked.
     */
    private const string QUESTION_NAME = '/^(is|has|can|should|was|does|needs|equals|contains)([A-Z]|$)/';

    /**
     * The functions that only read what they are given.
     */
    private const array READING_FUNCTIONS = [
        'abs',
        'array_key_exists',
        'array_keys',
        'array_values',
        'ceil',
        'count',
        'explode',
        'floor',
        'implode',
        'in_array',
        'intdiv',
        'is_array',
        'is_bool',
        'is_int',
        'is_string',
        'max',
        'min',
        'round',
        'str_contains',
        'str_ends_with',
        'str_starts_with',
        'strlen',
        'strtolower',
        'trim',
    ];

    /**
     * Whether the expression the assignment holds can give something else at a read of the local than it gave at the
     * assignment.
     */
    public static function mayChange(Node\FunctionLike $method, Expr\Assign $assign, string $name): bool
    {
        $statements = $method->getStmts() ?? [];

        if (self::hasOwnEffect($assign->expr)) {
            return true;
        }

        $reads = new NodeFinder()->find($statements, static fn (Node $node): bool => $node instanceof Expr\Variable
            && $node->name === $name && $node !== $assign->var);

        $isReadBefore = array_any($reads, static fn (Node $read): bool => $read->getStartFilePos() < $assign->getEndFilePos());

        if ($isReadBefore || self::isReadLater($statements, $assign, $reads)) {
            return true;
        }

        $watched = self::variablesOf($assign->expr) + [$name => true];
        $lastRead = max([0, ...array_map(static fn (Node $read): int => $read->getStartFilePos(), $reads)]);
        $loops = self::loopsAround($statements, $assign, $reads);

        return new NodeFinder()->findFirst($statements, static function (Node $node) use ($assign, $watched, $lastRead, $loops): bool {
            $isBetween = $node->getStartFilePos() > $assign->getEndFilePos() && $node->getEndFilePos() < $lastRead;
            $isRepeated = array_any($loops, static fn (Node $loop): bool => self::holds($loop, $node));

            return ($isBetween || $isRepeated) && $node !== $assign && self::changes($node, $watched);
        }) !== null;
    }

    /**
     * Whether a read stands in a closure, which may run after anything, or the method takes a reference.
     *
     * @param  array<Node>  $statements
     * @param  Expr\Assign  $assign
     * @param  array<Node>  $reads
     */
    private static function isReadLater(array $statements, Expr\Assign $assign, array $reads): bool
    {
        $closures = new NodeFinder()->find($statements, static fn (Node $node): bool => $node instanceof Expr\Closure
            || $node instanceof Expr\ArrowFunction);

        $isInClosure = array_any($closures, static fn (Node $closure): bool => ! self::holds($closure, $assign)
            && array_any($reads, static fn (Node $read): bool => self::holds($closure, $read)));

        return $isInClosure || new NodeFinder()->findFirst($statements, self::takesReference(...)) !== null;
    }

    /**
     * Whether the node binds a value by reference, so a write elsewhere may change it.
     */
    private static function takesReference(Node $node): bool
    {
        return $node instanceof Expr\AssignRef || ($node instanceof Stmt\Foreach_ && $node->byRef);
    }

    /**
     * The loops that hold the assignment or a read, but not both: everything in them may run between the two.
     *
     * @param  array<Node>  $statements
     * @param  Expr\Assign  $assign
     * @param  array<Node>  $reads
     * @return array<Node>
     */
    private static function loopsAround(array $statements, Expr\Assign $assign, array $reads): array
    {
        $loops = new NodeFinder()->find($statements, static fn (Node $node): bool => $node instanceof Stmt\For_
            || $node instanceof Stmt\Foreach_ || $node instanceof Stmt\While_ || $node instanceof Stmt\Do_);

        return array_filter($loops, static fn (Node $loop): bool => array_any(
            $reads,
            static fn (Node $read): bool => self::holds($loop, $read) !== self::holds($loop, $assign),
        ));
    }

    /**
     * Whether the outer node holds the inner one in the code.
     */
    private static function holds(Node $outer, Node $inner): bool
    {
        return $outer->getStartFilePos() <= $inner->getStartFilePos() && $outer->getEndFilePos() >= $inner->getEndFilePos();
    }

    /**
     * Whether asking the expression again can itself do something or give another answer.
     */
    private static function hasOwnEffect(Expr $expression): bool
    {
        return new NodeFinder()->findFirst($expression, static fn (Node $node): bool => self::writtenBy($node) !== []
            || (self::isCall($node) && ! self::isReading($node))) !== null;
    }

    /**
     * Whether the node can change a value: it writes a property or a watched variable, or it is a call that is not a
     * reading function or a question without arguments.
     *
     * @param  Node  $node
     * @param  array<string, true>  $watched
     */
    private static function changes(Node $node, array $watched): bool
    {
        if (self::isCall($node)) {
            $isAsked = self::isReading($node) && ($node instanceof Expr\FuncCall || $node->args === []);

            return ! $isAsked;
        }

        return array_any(self::writtenBy($node), static fn (Node $target): bool => new NodeFinder()->findFirst(
            [$target],
            static fn (Node $part): bool => $part instanceof Expr\PropertyFetch || $part instanceof Expr\NullsafePropertyFetch
                || $part instanceof Expr\StaticPropertyFetch
                || ($part instanceof Expr\Variable && is_string($part->name) && isset($watched[$part->name])),
        ) !== null);
    }

    /**
     * What the node writes to.
     *
     * @param  Node  $node
     * @return list<Node>
     */
    private static function writtenBy(Node $node): array
    {
        $targets = match (true) {
            $node instanceof Expr\Assign, $node instanceof Expr\AssignOp, $node instanceof Expr\AssignRef,
            $node instanceof Expr\PreInc, $node instanceof Expr\PostInc, $node instanceof Expr\PreDec,
            $node instanceof Expr\PostDec => [$node->var],
            $node instanceof Stmt\Unset_ => $node->vars,
            $node instanceof Stmt\Foreach_ => [$node->keyVar, $node->valueVar],
            $node instanceof Stmt\Catch_ => [$node->var],
            default => [],
        };

        return array_values(array_filter($targets));
    }

    /**
     * Whether the node runs code of its own.
     *
     * @phpstan-assert-if-true Expr\FuncCall|Expr\MethodCall|Expr\NullsafeMethodCall|Expr\StaticCall|Expr\New_|Expr\Yield_|Expr\YieldFrom|Expr\Include_|Expr\Eval_ $node
     */
    private static function isCall(Node $node): bool
    {
        return $node instanceof Expr\FuncCall || $node instanceof Expr\MethodCall || $node instanceof Expr\NullsafeMethodCall
            || $node instanceof Expr\StaticCall || $node instanceof Expr\New_ || $node instanceof Expr\Yield_
            || $node instanceof Expr\YieldFrom || $node instanceof Expr\Include_ || $node instanceof Expr\Eval_;
    }

    /**
     * Whether the call only reads: a reading function, or a method named as a question.
     */
    private static function isReading(Node $call): bool
    {
        if ($call instanceof Expr\FuncCall) {
            return $call->name instanceof Name && in_array(strtolower($call->name->getLast()), self::READING_FUNCTIONS, true);
        }

        $isMethod = $call instanceof Expr\MethodCall || $call instanceof Expr\NullsafeMethodCall || $call instanceof Expr\StaticCall;

        return $isMethod && $call->name instanceof Identifier && preg_match(self::QUESTION_NAME, $call->name->toString()) === 1;
    }

    /**
     * The names of the variables the expression reads, the object itself left out.
     *
     * @return array<string, true>
     */
    private static function variablesOf(Expr $expression): array
    {
        $names = [];

        foreach (new NodeFinder()->findInstanceOf($expression, Expr\Variable::class) as $variable) {
            if (is_string($variable->name) && $variable->name !== 'this') {
                $names[$variable->name] = true;
            }
        }

        return $names;
    }
}
