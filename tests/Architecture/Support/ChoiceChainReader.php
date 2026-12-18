<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Illuminate\Support\Str;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Return_;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Finds the chains of ifs or ternaries that pick one of three or more different fixed values, each by its own plain
 * yes-or-no answer (a local, a property or a call): a state that wants an enum and a match. Left alone are a chain
 * with a guard (a throw, a negated answer, a value worked out or empty), a chain that compares a value with constants,
 * and a chain whose answers all ask one subject other than the object itself.
 */
final class ChoiceChainReader
{
    /**
     * The fewest values a chain picks from for it to hold a state.
     */
    private const int FEWEST_VALUES = 3;

    /**
     * Every such chain in the method and in its closures.
     *
     * @param  ClassMethod  $method
     * @return list<ChoiceChain>
     */
    public static function chainsIn(ClassMethod $method): array
    {
        $chains = [];

        foreach (self::bodiesOf($method) as $statements) {
            $chain = self::ifChainOf(array_values($statements));

            if ($chain !== null) {
                $chains[] = $chain;
            }
        }

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Ternary::class) as $ternary) {
            $chain = self::isOuterTernary($ternary) ? self::ternaryChainOf($ternary) : null;

            if ($chain !== null) {
                $chains[] = $chain;
            }
        }

        return $chains;
    }

    /**
     * The statement lists that end a function: the method's body and the body of each closure in it.
     *
     * @param  ClassMethod  $method
     * @return list<array<Stmt>>
     */
    private static function bodiesOf(ClassMethod $method): array
    {
        $bodies = [$method->stmts ?? []];

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Closure::class) as $closure) {
            $bodies[] = $closure->stmts;
        }

        return $bodies;
    }

    /**
     * The chain of ifs the statements end with, each returning a value, and the value returned last; none when they
     * end otherwise.
     *
     * @param  list<Stmt>  $statements
     * @return ChoiceChain|null
     */
    private static function ifChainOf(array $statements): ChoiceChain|null
    {
        $index = count($statements) - 1;
        $last = $statements[$index] ?? null;
        $branches = [];
        $fallback = null;
        $start = $last;

        if ($last instanceof Return_ && $last->expr !== null) {
            $fallback = $last->expr;
        }

        if ($last instanceof If_ && $last->else !== null) {
            $fallback = self::returnedValueOf($last->else->stmts);
            $branches = self::branchesOf($last) ?? [];
        }

        $isEndedByElse = $last instanceof If_;

        if ($fallback === null || ($isEndedByElse && $branches === [])) {
            return null;
        }

        for ($index--; $index >= 0; $index--) {
            $statement = $statements[$index];
            $previousBranches = $statement instanceof If_ && $statement->else === null ? self::branchesOf($statement) : null;

            if ($previousBranches === null) {
                break;
            }

            $branches = [
                ...$previousBranches,
                ...$branches,
            ];

            $start = $statement;
        }

        return self::chainOf($start, $branches, $fallback);
    }

    /**
     * The answer and the value of the if and of each of its elseifs; none when one of them does more than return.
     *
     * @param  If_  $if
     * @return list<array{Expr, Expr}>|null
     */
    private static function branchesOf(If_ $if): array|null
    {
        $branches = [];

        foreach ([
            $if,
            ...$if->elseifs,
        ] as $branch) {
            $value = self::returnedValueOf($branch->stmts);

            if ($value === null) {
                return null;
            }

            $branches[] = [
                $branch->cond,
                $value,
            ];
        }

        return $branches;
    }

    /**
     * The value a block returns when returning it is all it does.
     *
     * @param  array<Stmt>  $statements
     * @return Expr|null
     */
    private static function returnedValueOf(array $statements): Expr|null
    {
        $statement = count($statements) === 1 ? reset($statements) : null;

        if ($statement instanceof Return_) {
            return $statement->expr;
        }

        return null;
    }

    /**
     * Whether the node is a ternary that no other ternary holds as its last value.
     */
    private static function isOuterTernary(Node $node): bool
    {
        $parent = $node->getAttribute('parent');
        $isInnerValue = $parent instanceof Ternary && $parent->else === $node;

        return $node instanceof Ternary && $node->if !== null && ! $isInnerValue;
    }

    /**
     * The chain of the ternary and the ternaries that stand as its last value.
     */
    private static function ternaryChainOf(Ternary $ternary): ChoiceChain|null
    {
        $branches = [];
        $node = $ternary;

        while ($node instanceof Ternary && $node->if !== null) {
            $branches[] = [
                $node->cond,
                $node->if,
            ];

            $node = $node->else;
        }

        return self::chainOf($ternary, $branches, $node);
    }

    /**
     * The chain when it picks three or more different fixed values, each by its own plain answer; none otherwise.
     *
     * @param  Node  $start
     * @param  list<array{Expr, Expr}>  $branches
     * @param  Expr  $fallback
     * @return ChoiceChain|null
     */
    private static function chainOf(Node $start, array $branches, Expr $fallback): ChoiceChain|null
    {
        $questions = array_column($branches, 0);

        $values = [
            ...array_column($branches, 1),
            $fallback,
        ];

        $isState = count($values) >= self::FEWEST_VALUES
            && array_all($questions, self::isPlainQuestion(...))
            && array_all($values, FixedValueReader::isFixed(...))
            && self::isEachDistinct($questions)
            && self::isEachDistinct($values)
            && ! self::shareSubject($questions)
            && ! self::workOutCase($values);

        if ($isState) {
            return new ChoiceChain($start, count($values));
        }

        return null;
    }

    /**
     * Whether the condition is a yes-or-no answer read as it is: a local, a property, or a call that compares nothing
     * with a constant.
     */
    private static function isPlainQuestion(Expr $condition): bool
    {
        return match (true) {
            $condition instanceof Variable => is_string($condition->name) && $condition->name !== 'this',
            $condition instanceof PropertyFetch, $condition instanceof NullsafePropertyFetch,
            $condition instanceof StaticPropertyFetch => true,
            $condition instanceof MethodCall, $condition instanceof NullsafeMethodCall,
            $condition instanceof StaticCall, $condition instanceof FuncCall => self::isPlainCall($condition),
            default => false,
        };
    }

    /**
     * Whether the call is made, not handed on, and takes no constant to compare with.
     */
    private static function isPlainCall(MethodCall|NullsafeMethodCall|StaticCall|FuncCall $call): bool
    {
        if ($call->isPartialFunctionApplication()) {
            return false;
        }

        foreach ($call->getArgs() as $argument) {
            if (self::isConstant($argument->value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether the value is written in the code: a literal, a constant, a case or a list.
     */
    private static function isConstant(Expr $value): bool
    {
        return $value instanceof Scalar || $value instanceof ClassConstFetch || $value instanceof ConstFetch
            || $value instanceof Array_;
    }

    /**
     * Whether no two of the nodes are the same code.
     *
     * @param  list<Expr>  $nodes
     * @return bool
     */
    private static function isEachDistinct(array $nodes): bool
    {
        foreach ($nodes as $index => $node) {
            foreach (array_slice($nodes, $index + 1) as $other) {
                if (NodeComparer::isSame($node, $other)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Whether the values are cases of one enum named for a status or a type: the one place that works out its case.
     *
     * @param  list<Expr>  $values
     * @return bool
     */
    private static function workOutCase(array $values): bool
    {
        $enums = array_map(static fn (Expr $value): string => $value instanceof ClassConstFetch && $value->class instanceof Name
            ? $value->class->getLast()
            : $value::class, $values);

        return count(array_unique($enums)) === 1 && Str::endsWith($enums[0], ['Status', 'Type']);
    }

    /**
     * Whether every answer asks the same subject, other than the object itself: one value asked several ways.
     *
     * @param  list<Expr>  $questions
     * @return bool
     */
    private static function shareSubject(array $questions): bool
    {
        $subjects = array_map(self::subjectOf(...), $questions);
        $first = $subjects[0] ?? null;

        if ($first === null || self::isTheObject($first)) {
            return false;
        }

        foreach ($subjects as $subject) {
            if ($subject === null || ! NodeComparer::isSame($first, $subject)) {
                return false;
            }
        }

        return true;
    }

    /**
     * What the answer asks about: the receiver of a method, the first value handed to a function, or the local or
     * property itself; none for a call of the class's own static method.
     */
    private static function subjectOf(Expr $question): Expr|null
    {
        $isSelfCall = $question instanceof StaticCall && $question->class instanceof Name
            && in_array(strtolower($question->class->toString()), ['self', 'static'], true);

        $firstArgument = $question instanceof FuncCall || $question instanceof StaticCall ? ($question->getRawArgs()[0] ?? null) : null;

        return match (true) {
            $isSelfCall => null,
            $question instanceof MethodCall, $question instanceof NullsafeMethodCall => $question->var,
            $question instanceof FuncCall, $question instanceof StaticCall => $firstArgument instanceof Arg ? $firstArgument->value : null,
            default => $question,
        };
    }

    /**
     * Whether the subject is the object itself.
     */
    private static function isTheObject(Expr $subject): bool
    {
        return $subject instanceof Variable && $subject->name === 'this';
    }
}
