<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;

/**
 * Every concrete class declared in a Data or a Values namespace, with its full name and the folder word it sits under,
 * so a test can ask whether it is a Spatie data class; a builder named for the Data it fills (*DataFields) is left out.
 *
 * @implements FileScan<array{line: int, class: string, folder: string}>
 */
final readonly class DataClassScan implements FileScan
{
    private const array FOLDERS = ['Data', 'Values'];

    public function key(): string
    {
        return 'data-classes-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $found = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, Namespace_::class) as $namespace) {
            $parts = $namespace->name?->getParts() ?? [];
            $folder = array_values(array_intersect($parts, self::FOLDERS));

            if ($folder === []) {
                continue;
            }

            foreach (new NodeFinder()->findInstanceOf($namespace->stmts, Class_::class) as $class) {
                $isBuilder = $class->name !== null && str_ends_with($class->name->toString(), 'DataFields');

                if ($class->name === null || $class->isAbstract() || $isBuilder) {
                    continue;
                }

                $found[] = [
                    'line' => $class->getStartLine(),
                    'class' => implode('\\', $parts).'\\'.$class->name->toString(),
                    'folder' => $folder[0],
                ];
            }
        }

        return $found;
    }
}
