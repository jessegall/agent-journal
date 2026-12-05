<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every class or interface whose name ends in Resolver, by its full name, outside an Attributes namespace, where the
 * attribute that names a resolver lives.
 *
 * @implements FileScan<array{line: int, class: string}>
 */
final readonly class ResolverClassScan implements FileScan
{
    public function key(): string
    {
        return 'resolver-classes-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $found = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, Namespace_::class) as $namespace) {
            $pieces = $namespace->name?->getParts() ?? [];

            if (in_array('Attributes', $pieces, true)) {
                continue;
            }

            $types = [
                ...new NodeFinder()->findInstanceOf($namespace->stmts, Class_::class),
                ...new NodeFinder()->findInstanceOf($namespace->stmts, Interface_::class),
            ];

            foreach ($types as $type) {
                $name = $type->name?->toString();

                if ($name !== null && str_ends_with($name, 'Resolver')) {
                    $found[] = ['line' => $type->getStartLine(), 'class' => implode('\\', $pieces).'\\'.$name];
                }
            }
        }

        return $found;
    }
}
