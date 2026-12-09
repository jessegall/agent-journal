<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Enum_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The classes, interfaces, traits and enums a file declares, by full name, each marked whether it is an enum.
 *
 * @extends ArchitectureValidator<array{name: string, enum: bool}>
 */
final readonly class TypesDeclared extends ArchitectureValidator
{
    public function key(): string
    {
        return 'types-declared-1';
    }

    public function collect(ParsedFile $file): array
    {
        $types = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $type) {
            $name = $type->namespacedName?->toString();

            if ($name !== null) {
                $types[] = ['name' => $name, 'enum' => $type instanceof Enum_];
            }
        }

        return $types;
    }
}
