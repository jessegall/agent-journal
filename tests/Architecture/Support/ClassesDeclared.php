<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The classes a file declares, by full name; what they extend is asked of the running code afterwards, so a parent
 * changed in another file never leaves a stale finding.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ClassesDeclared extends ArchitectureValidator
{
    public function key(): string
    {
        return 'classes-declared-1';
    }

    public function collect(ParsedFile $file): array
    {
        return array_values(array_filter(array_map(
            fn (Class_ $class) => $class->namespacedName?->toString() ?? '',
            NodeIndex::findInstanceOf($file->statements, Class_::class),
        ), fn (string $name) => $name !== ''));
    }
}
