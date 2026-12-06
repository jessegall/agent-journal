<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every class a file makes with new, by its line: what ResolverInstantiationTest reads to find a resolver made with
 * new instead of by the resolver factory.
 *
 * @implements FileScan<array{line: int, class: string}>
 */
final readonly class ResolverInstantiationScan implements FileScan
{
    public function key(): string
    {
        return 'resolver-instantiation-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $made = new NodeFinder()->findInstanceOf($file->statements, New_::class);
        $named = array_filter($made, self::namesItsClass(...));

        return array_values(array_map(self::findingOf(...), $named));
    }

    private static function namesItsClass(New_ $made): bool
    {
        return $made->class instanceof Name;
    }

    /**
     * @return array{line: int, class: string}
     */
    private static function findingOf(New_ $made): array
    {
        $class = $made->class instanceof Name ? $made->class->toString() : '';

        return ['line' => $made->getStartLine(), 'class' => $class];
    }
}
