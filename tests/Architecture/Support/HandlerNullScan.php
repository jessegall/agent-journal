<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * Every handle method that answers null: a return null, or a Generator whose doc comment returns null.
 * HandlerNullResultTest reads it.
 *
 * @extends ArchitectureValidator<array{line: int, class: string}>
 */
final readonly class HandlerNullScan extends ArchitectureValidator
{
    private const string NULL_GENERATOR = '/@return\s+Generator<[^>]*,\s*null\s*>/';

    public function key(): string
    {
        return 'handler-null-1';
    }

    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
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

        if (self::regexMatch(self::NULL_GENERATOR, $comment) === 1) {
            return true;
        }

        $returns = NodeIndex::findInstanceOf($handle->stmts ?? [], Return_::class);

        return array_any($returns, self::returnsNull(...));
    }

    private static function returnsNull(Return_ $return): bool
    {
        return $return->expr instanceof ConstFetch && strtolower($return->expr->name->toString()) === 'null';
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a null return and a null generator are found and a void one is not', ['tests/Fixtures/HandlerNull'], [['line' => 18, 'class' => 'Tests\Fixtures\HandlerNull\NullGeneratorHandler'], ['line' => 14, 'class' => 'Tests\Fixtures\HandlerNull\NullReturningHandler']]), new FixtureCase('no handler returns null', ['tests/Fixtures/HandlerNull'], [['line' => 18, 'class' => 'Tests\Fixtures\HandlerNull\NullGeneratorHandler'], ['line' => 14, 'class' => 'Tests\Fixtures\HandlerNull\NullReturningHandler']])];
    }
}
