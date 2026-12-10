<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a model that names a resolver: a model reads no records through one, its reads are makers on its resolver.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ModelResolverUseScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'model-resolver-use-1';
    }

    public function collect(ParsedFile $file): array
    {
        if (! str_contains($file->path, '/Models/') || ! str_contains($file->code, 'Resolver')) {
            return [];
        }

        $findings = [];

        foreach (NodeIndex::find($file->statements, self::namesAResolver(...)) as $name) {
            $findings[] = "{$file->path}:{$name->getStartLine()} names a resolver";
        }

        return array_values(array_unique($findings));
    }

    private static function namesAResolver(Node $node): bool
    {
        return $node instanceof Name && str_ends_with($node->toString(), 'Resolver');
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a model that names a resolver is found', ['tests/Fixtures/Architecture/ModelResolverUse/Models/Note.php'], ['tests/Fixtures/Architecture/ModelResolverUse/Models/Note.php:19 names a resolver'])];
            }
        };
    }
}
