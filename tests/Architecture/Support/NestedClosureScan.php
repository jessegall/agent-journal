<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BinaryOp\BooleanAnd;
use PhpParser\Node\Expr\BinaryOp\BooleanOr;
use PhpParser\Node\Expr\BinaryOp\LogicalAnd;
use PhpParser\Node\Expr\BinaryOp\LogicalOr;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\Variable;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The closures of a file that read inside out: one kept in a local variable to be called or passed on later, one that
 * holds another closure, and a loop given a closure as one side of a condition. A private method named for what it
 * answers takes their place, passed on as $this->method(...) where a callable is needed.
 *
 * @extends ArchitectureValidator<array{line: int, fault: string}>
 */
final readonly class NestedClosureScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'nested-closures-1';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Assign::class) as $assign) {
            if ($assign->var instanceof Variable && self::isClosure($assign->expr)) {
                $results[] = ['line' => $assign->getStartLine(), 'fault' => 'a closure kept in a local variable: make it a private method'];
            }
        }

        foreach (NodeIndex::find($file->statements, self::isClosure(...)) as $closure) {
            $body = match (true) {
                $closure instanceof ArrowFunction => [$closure->expr],
                $closure instanceof Closure => $closure->stmts,
                default => [],
            };

            if (NodeIndex::findFirst($body, self::isClosure(...)) !== null) {
                $results[] = ['line' => $closure->getStartLine(), 'fault' => 'a closure that holds another closure: make the inner one a private method'];
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, BinaryOp::class) as $condition) {
            if (! self::isCondition($condition)) {
                continue;
            }

            foreach ([$condition->left, $condition->right] as $side) {
                $side = $side instanceof BooleanNot ? $side->expr : $side;

                if (self::takesClosure($side)) {
                    $results[] = ['line' => $side->getStartLine(), 'fault' => 'a loop with a closure as one side of a condition: name it as a private method'];
                }
            }
        }

        return $results;
    }

    /**
     * @phpstan-assert-if-true BooleanAnd|BooleanOr|LogicalAnd|LogicalOr $node
     */
    private static function isCondition(Node $node): bool
    {
        return $node instanceof BooleanAnd || $node instanceof BooleanOr || $node instanceof LogicalAnd
            || $node instanceof LogicalOr;
    }

    /**
     * Whether the expression is a call given a closure, such as array_any($owners, fn ...) or $tasks->contains(fn ...).
     */
    private static function takesClosure(Node $node): bool
    {
        return $node instanceof CallLike && ! $node->isFirstClassCallable()
            && array_any($node->getArgs(), fn (Node\Arg $argument) => self::isClosure($argument->value));
    }

    private static function isClosure(Node $node): bool
    {
        return $node instanceof Closure || $node instanceof ArrowFunction;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('no closure of the project is kept nested or a looping side of a condition', ['tests/Fixtures/NestedClosures'], [['line' => 19, 'fault' => 'a closure kept in a local variable: make it a private method'], ['line' => 26, 'fault' => 'a closure that holds another closure: make the inner one a private method'], ['line' => 31, 'fault' => 'a loop with a closure as one side of a condition: name it as a private method']]), new FixtureCase('a kept a nested and a looping closure are listed and a method passed on and one level are not', ['tests/Fixtures/NestedClosures'], [['line' => 19, 'fault' => 'a closure kept in a local variable: make it a private method'], ['line' => 26, 'fault' => 'a closure that holds another closure: make the inner one a private method'], ['line' => 31, 'fault' => 'a loop with a closure as one side of a condition: name it as a private method']]), new FixtureCase('the tool leaves the kept closure and the loop whose type the tree cannot tell', ['tests/Fixtures/NestedClosures'], [['line' => 19, 'fault' => 'a closure kept in a local variable: make it a private method'], ['line' => 26, 'fault' => 'a closure that holds another closure: make the inner one a private method'], ['line' => 31, 'fault' => 'a loop with a closure as one side of a condition: name it as a private method']])];
    }
}
