<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Facts;

use Override;
use PhpParser\Node\Stmt\Namespace_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The namespaces a file declares, each with its line; the global namespace has an empty name.
 *
 * @extends CodeValidator<array{name: string, line: int}>
 */
final readonly class NamespacesDeclared extends CodeValidator
{
    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'namespaces-declared-1';
    }

    #[Override]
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
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase {};
    }
}
