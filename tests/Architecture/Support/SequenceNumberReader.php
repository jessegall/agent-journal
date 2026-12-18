<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Domains\NumberAllocator;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp\Plus;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use Tests\Support\ScanCache\NodeIndex;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\TreeTypeReader;

/**
 * Reads the columns a model numbers by hand: a column set, straight or through a local, to the next number of the
 * model's sequence (NumberAllocator::of(...)->next()), to NumberAllocator::nextAmong(...), or to the highest value plus
 * one ((int) ...->max('column') + 1).
 */
final class SequenceNumberReader
{
    /**
     * The column the model's sequence and NumberAllocator::nextAmong count.
     */
    private const string NUMBER_COLUMN = 'number';

    /**
     * The allocator's method that gives the allocator of a model's sequence.
     */
    private const string SEQUENCE_METHOD = 'of';

    /**
     * The allocator's method that gives the next number of the sequence.
     */
    private const string NEXT_METHOD = 'next';

    /**
     * The allocator's method that gives the next number among the records of one root.
     */
    private const string AMONG_METHOD = 'nextAmong';

    /**
     * The query method that gives the highest value of a column.
     */
    private const string HIGHEST_METHOD = 'max';

    /**
     * Each column the methods of the class number by hand.
     *
     * @param  Class_  $class
     * @return list<SequenceNumberAssignment>
     */
    public static function assignmentsIn(Class_ $class): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($class->getMethods(), Assign::class) as $assign) {
            $assignment = self::assignmentOf($assign);

            if ($assignment !== null) {
                $found[] = $assignment;
            }
        }

        return $found;
    }

    /**
     * The hand-worked number the assignment gives a column, straight or through a local; none for any other assignment.
     */
    private static function assignmentOf(Assign $assign): SequenceNumberAssignment|null
    {
        $statement = $assign->getAttribute('parent');
        $method = self::methodAround($assign);
        $target = $assign->var;

        if ($statement instanceof Expression && $target instanceof PropertyFetch && $method !== null) {
            return self::columnAssignmentOf($assign, $statement, $target, $method);
        }

        return null;
    }

    /**
     * The hand-worked number a statement of its own gives a column; none for any other value.
     */
    private static function columnAssignmentOf(
        Assign $assign,
        Expression $statement,
        PropertyFetch $target,
        ClassMethod $method,
    ): SequenceNumberAssignment|null {
        if (! $target->name instanceof Identifier) {
            return null;
        }

        $column = $target->name->toString();
        $local = self::localOf($assign, $method);
        $value = $local === null ? $assign->expr : $local->expr;

        if (self::isSequenceNumber($value)) {
            return new SequenceNumberAssignment(
                $statement,
                $target,
                $column,
                $method,
                self::NUMBER_COLUMN,
                null,
                $local,
            );
        }

        $among = self::amongArgumentOf($value);

        if ($among !== null) {
            $record = self::recordOf($among);

            return new SequenceNumberAssignment(
                $statement,
                $target,
                $column,
                $method,
                self::NUMBER_COLUMN,
                $record,
                $local,
            );
        }

        $highest = self::highestCallOf($value);
        $countedColumn = $highest === null ? null : self::columnArgumentOf($highest);

        if ($highest !== null && $countedColumn !== null) {
            $record = self::recordOf($highest->var);

            return new SequenceNumberAssignment(
                $statement,
                $target,
                $column,
                $method,
                $countedColumn,
                $record,
                $local,
            );
        }

        return null;
    }

    /**
     * The one plain assignment of the local the assignment's value reads, in the method; none when the value is no
     * local or the method gives it more than one value.
     */
    private static function localOf(Assign $assign, ClassMethod $method): Assign|null
    {
        $name = $assign->expr instanceof Variable ? $assign->expr->name : null;

        if (! is_string($name)) {
            return null;
        }

        $locals = [];

        foreach (NodeIndex::findInstanceOf($method, Assign::class) as $candidate) {
            if (TreeTypeReader::isVariableNamed($candidate->var, $name)) {
                $locals[] = $candidate;
            }
        }

        $only = count($locals) === 1 ? $locals[0] : null;

        if ($only?->getAttribute('parent') instanceof Expression) {
            return $only;
        }

        return null;
    }

    /**
     * Whether the value is the next number of a model's sequence: NumberAllocator::of(...)->next().
     */
    private static function isSequenceNumber(Expr $value): bool
    {
        return $value instanceof MethodCall && self::isNamed($value->name, self::NEXT_METHOD)
            && $value->var instanceof StaticCall && self::isAllocatorCall($value->var, self::SEQUENCE_METHOD);
    }

    /**
     * The records NumberAllocator::nextAmong(...) counts among, when the value is that call.
     */
    private static function amongArgumentOf(Expr $value): Expr|null
    {
        if ($value instanceof StaticCall && self::isAllocatorCall($value, self::AMONG_METHOD)) {
            return $value->getArgs()[0]->value ?? null;
        }

        return null;
    }

    /**
     * The ...->max('column') call of a value that is its result plus one, cast to an integer or not.
     */
    private static function highestCallOf(Expr $value): MethodCall|null
    {
        if (! $value instanceof Plus) {
            return null;
        }

        $highest = $value->left instanceof Expr\Cast\Int_ ? $value->left->expr : $value->left;
        $isOne = $value->right instanceof Node\Scalar\Int_ && $value->right->value === 1;

        if ($highest instanceof MethodCall && $isOne && self::isNamed($highest->name, self::HIGHEST_METHOD)) {
            return $highest;
        }

        return null;
    }

    /**
     * The column a ...->max('column') call names; none when it names none as a literal.
     */
    private static function columnArgumentOf(MethodCall $call): string|null
    {
        $value = $call->isPartialFunctionApplication() ? null : ($call->getArgs()[0]->value ?? null);

        if ($value instanceof String_) {
            return $value->value;
        }

        return null;
    }

    /**
     * The record whose relation the records come from: $inbox of $inbox->messages(), or the records themselves.
     */
    private static function recordOf(Expr $records): Expr
    {
        if ($records instanceof MethodCall) {
            return $records->var;
        }

        return $records;
    }

    /**
     * Whether the call is the method of the engine's NumberAllocator.
     */
    private static function isAllocatorCall(StaticCall $call, string $method): bool
    {
        return $call->class instanceof Name && CodebaseTree::resolvedNameOf($call->class) === NumberAllocator::class
            && self::isNamed($call->name, $method);
    }

    /**
     * Whether the name of a call is the expected one.
     */
    private static function isNamed(Node $name, string $expected): bool
    {
        return $name instanceof Identifier && $name->toString() === $expected;
    }

    /**
     * The method the node stands in; none outside a method.
     */
    private static function methodAround(Node $node): ClassMethod|null
    {
        for ($scope = $node->getAttribute('parent'); $scope !== null; $scope = $scope->getAttribute('parent')) {
            if ($scope instanceof ClassMethod) {
                return $scope;
            }
        }

        return null;
    }
}
