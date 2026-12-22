<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Reads the steps a model hands to its private methods, and who calls them.
 */
final readonly class ModelStepReader
{
    /**
     * The method of every model that sets the values of a Data.
     */
    public const string FILL_FROM_DATA = 'fillFromData';

    /**
     * The word the name of an assert starts with.
     */
    private const string ASSERT = 'assert';

    /**
     * The private methods of the class that set columns and that one statement alone calls, each with that call. A private
     * method that only calls others, an assert and one whose value is used are no such step.
     *
     * @param  Class_  $class
     * @return list<array{method: ClassMethod, call: MethodCall|StaticCall}>
     */
    public static function stepsCalledOnce(Class_ $class): array
    {
        $steps = [];

        foreach ($class->getMethods() as $method) {
            $calls = self::isStep($method) ? self::callsOf($class, $method) : [];

            $isCalledOnce = count($calls) === 1 && self::isStatement($class, $calls[0]);

            if ($isCalledOnce) {
                $steps[] = [
                    'method' => $method,
                    'call' => $calls[0],
                ];
            }
        }

        return $steps;
    }

    /**
     * Whether the statement calls fillFromData.
     */
    public static function takesData(Node $node): bool
    {
        return $node instanceof MethodCall
            && $node->name instanceof Identifier
            && $node->name->toString() === self::FILL_FROM_DATA;
    }

    /**
     * Whether the method is private, no assert, and sets a column.
     */
    private static function isStep(ClassMethod $method): bool
    {
        $canBeStep = $method->isPrivate() && ! str_starts_with($method->name->toString(), self::ASSERT);

        return $canBeStep && NodeIndex::findFirst($method->stmts ?? [], self::setsColumns(...)) !== null;
    }

    /**
     * Whether the node sets a column, or those of a Data.
     */
    private static function setsColumns(Node $node): bool
    {
        $setsOne = $node instanceof Assign && $node->var instanceof PropertyFetch;

        return $setsOne || self::takesData($node);
    }

    /**
     * Whether the call is a statement of its own in the class.
     */
    private static function isStatement(Class_ $class, MethodCall|StaticCall $call): bool
    {
        $statements = NodeIndex::findInstanceOf([$class], Expression::class);

        return array_any($statements, static fn (Expression $statement): bool => $statement->expr === $call);
    }

    /**
     * Every call of the method in its class, a reference to it as a callable included.
     *
     * @param  Class_  $class
     * @param  ClassMethod  $method
     * @return list<MethodCall|StaticCall>
     */
    private static function callsOf(Class_ $class, ClassMethod $method): array
    {
        $calls = [
            ...NodeIndex::findInstanceOf([$class], MethodCall::class),
            ...NodeIndex::findInstanceOf([$class], StaticCall::class),
        ];

        $name = $method->name->toString();
        $isCall = static fn (MethodCall|StaticCall $call): bool => $call->name instanceof Identifier
            && $call->name->toString() === $name;

        return array_values(array_filter($calls, $isCall));
    }
}
