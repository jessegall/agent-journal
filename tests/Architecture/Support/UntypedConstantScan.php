<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\ClassConst;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The class constants of a file declared without a type, each with its line and name.
 *
 * @extends ArchitectureValidator<array{line: int, name: string}>
 */
final readonly class UntypedConstantScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'untyped-constant-1';
    }

    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassConst::class) as $declaration) {
            if ($declaration->type !== null) {
                continue;
            }

            foreach ($declaration->consts as $constant) {
                $found[] = ['line' => $declaration->getStartLine(), 'name' => $constant->name->toString()];
            }
        }

        return $found;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('every class constant declares its type', ['tests/Fixtures/ClassConstants'], [['line' => 14, 'name' => 'UNTYPED']]), new FixtureCase('a constant without its type is found', ['tests/Fixtures/ClassConstants/UntypedLimit.php', 'tests/Fixtures/ClassConstants'], [['line' => 14, 'name' => 'UNTYPED']])];
    }
}
