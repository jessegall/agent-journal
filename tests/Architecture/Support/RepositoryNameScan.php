<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The classes and interfaces a file declares whose name ends in Repository.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class RepositoryNameScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'repository-names-1';
    }

    public function collect(ParsedFile $file): array
    {
        $declarations = NodeIndex::findInstanceOf($file->statements, ClassLike::class);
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
