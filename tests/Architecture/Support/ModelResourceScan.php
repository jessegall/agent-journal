<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each class a file declares with the class it extends and the Resource its asResource() gives, read from the syntax
 * alone, so a model without that method is found without loading it.
 *
 * @implements FileScan<array{class: string, parent: string, isAbstract: bool, resource: string|null, place: string}>
 */
final readonly class ModelResourceScan implements FileScan
{
    public function key(): string
    {
        return 'model-resource-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $classes = [];
        $path = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->path);

        foreach (new NodeFinder()->findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->namespacedName === null || $class->extends === null) {
                continue;
            }

            $method = $class->getMethod('asResource');
            $returned = $method?->returnType;

            $classes[] = [
                'class' => $class->namespacedName->toString(),
                'parent' => $class->extends->toString(),
                'isAbstract' => $class->isAbstract(),
                'resource' => $method === null ? null : ($returned instanceof Name ? $returned->toString() : ''),
                'place' => "{$path}:{$class->getStartLine()}",
            ];
        }

        return $classes;
    }
}
