<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\Namespace_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The namespaces a file declares, each with its line; the global namespace has an empty name.
 *
 * @extends ArchitectureValidator<array{name: string, line: int}>
 */
final readonly class NamespacesDeclared extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'namespaces-declared-1';
    }

    public function collect(ParsedFile $file): array
    {
        $findInstance = NodeIndex::findInstanceOf($file->statements, Namespace_::class);

        return array_map(
            fn (Namespace_ $namespace) => [
                'name' => $namespace->name?->toString() ?? '',
                'line' => $namespace->getStartLine(),
            ],
            $findInstance,
        );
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
