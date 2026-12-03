<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\Variable;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;

/**
 * The closures of a file that read inside out: one kept in a local variable to be called or passed on later, and one
 * that holds another closure. A private method passed on as $this->method(...) takes their place.
 *
 * @implements FileScan<array{line: int, fault: string}>
 */
final readonly class NestedClosureScan implements FileScan
{
    public function key(): string
    {
        return 'nested-closures-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $results = [];

        foreach ($finder->findInstanceOf($file->statements, Assign::class) as $assign) {
            if ($assign->var instanceof Variable && self::isClosure($assign->expr)) {
                $results[] = ['line' => $assign->getStartLine(), 'fault' => 'a closure kept in a local variable: make it a private method'];
            }
        }

        foreach ($finder->find($file->statements, self::isClosure(...)) as $closure) {
            $body = match (true) {
                $closure instanceof ArrowFunction => [$closure->expr],
                $closure instanceof Closure => $closure->stmts,
                default => [],
            };

            if ($finder->findFirst($body, self::isClosure(...)) !== null) {
                $results[] = ['line' => $closure->getStartLine(), 'fault' => 'a closure that holds another closure: make the inner one a private method'];
            }
        }

        return $results;
    }

    private static function isClosure(Node $node): bool
    {
        return $node instanceof Closure || $node instanceof ArrowFunction;
    }
}
