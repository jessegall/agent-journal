<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The classes and interfaces a file declares whose name ends in Repository.
 *
 * @implements FileScan<string>
 */
final readonly class RepositoryNameScan implements FileScan
{
    public function key(): string
    {
        return 'repository-names-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $declarations = new NodeFinder()->findInstanceOf($file->statements, ClassLike::class);
        $names = array_map(self::nameOf(...), $declarations);

        return array_values(array_filter($names, self::isRepositoryName(...)));
    }

    private static function nameOf(ClassLike $declaration): string
    {
        return $declaration->name?->toString() ?? '';
    }

    private static function isRepositoryName(string $name): bool
    {
        return str_ends_with($name, 'Repository');
    }
}
