<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every handle method that answers null: a return null, or a Generator whose doc comment returns null.
 * HandlerNullResultTest reads it.
 *
 * @implements FileScan<array{line: int, class: string}>
 */
final readonly class HandlerNullScan implements FileScan
{
    private const string NULL_GENERATOR = '/@return\s+Generator<[^>]*,\s*null\s*>/';

    public function key(): string
    {
        return 'handler-null-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $findings = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, Class_::class) as $class) {
            $handle = $class->getMethod('handle');

            if ($class->namespacedName === null || ! $handle instanceof ClassMethod || ! self::returnsNullResult($handle)) {
                continue;
            }

            $findings[] = ['line' => $handle->getStartLine(), 'class' => $class->namespacedName->toString()];
        }

        return $findings;
    }

    private static function returnsNullResult(ClassMethod $handle): bool
    {
        $comment = (string) $handle->getDocComment()?->getText();

        if (preg_match(self::NULL_GENERATOR, $comment) === 1) {
            return true;
        }

        $returns = new NodeFinder()->findInstanceOf($handle->stmts ?? [], Return_::class);

        return array_any($returns, self::returnsNull(...));
    }

    private static function returnsNull(Return_ $return): bool
    {
        return $return->expr instanceof ConstFetch && strtolower($return->expr->name->toString()) === 'null';
    }
}
