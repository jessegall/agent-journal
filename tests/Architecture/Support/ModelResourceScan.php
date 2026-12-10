<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Each class a file declares with the class it extends and the Resource its asResource() gives, read from the syntax
 * alone, so a model without that method is found without loading it.
 *
 * @extends ArchitectureValidator<array{class: string, parent: string, isAbstract: bool, resource: string|null, place: string}>
 */
final readonly class ModelResourceScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'model-resource-1';
    }

    public function collect(ParsedFile $file): array
    {
        $classes = [];
        $path = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->path);

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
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

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase {};
    }
}
