<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The page data resolvers not named for data: each class that extends PageDataResolver and whose name does not end
 * in DataResolver, as its full class name. PageDataResolverNamesTest reads it.
 *
 * @implements FileScan<string>
 */
final readonly class PageDataResolverNameScan implements FileScan
{
    private const string BASE = 'PageDataResolver';

    private const string SUFFIX = 'DataResolver';

    public function key(): string
    {
        return 'page-data-resolver-names-1';
    }

    /**
     * @return list<string>
     */
    public function resultsIn(ParsedFile $file): array
    {
        $found = [];

        foreach (new NodeFinder()->findInstanceOf($file->statements, Class_::class) as $class) {
            if (self::isMisnamed($class)) {
                $found[] = (string) $class->namespacedName?->toString();
            }
        }

        return $found;
    }

    /**
     * The name the class takes: its Resolver ending becomes DataResolver.
     */
    public static function dataNameOf(string $class): string
    {
        $stem = preg_replace('/Resolver$/', '', $class) ?? $class;

        return $stem.self::SUFFIX;
    }

    private static function isMisnamed(Class_ $class): bool
    {
        $isPageDataResolver = $class->extends?->getLast() === self::BASE;
        $name = (string) $class->name?->toString();

        return $isPageDataResolver && ! str_ends_with($name, self::SUFFIX);
    }
}
