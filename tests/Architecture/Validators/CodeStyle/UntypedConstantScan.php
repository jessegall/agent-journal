<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node\Stmt\ClassConst;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\ClassConstantTypeWriter;

/**
 * The class constants of a file declared without a type, each with its line and name.
 *
 * @extends CodeValidator<array{line: int, name: string}>
 */
final readonly class UntypedConstantScan extends CodeValidator
{

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'untyped-constant-1';
    }

    /**
     * Every folder of the domains, and what starts the application.
     *
     * @return list<string>
     */
    #[Override]
    public function alsoReads(): array
    {
        return array_map(base_path(...), ['domain', 'config', 'database', 'routes']);
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassConst::class) as $declaration) {
            if ($declaration->type !== null) {
                continue;
            }

            foreach ($declaration->consts as $constant) {
                $found[] = [
                    'line' => $declaration->getStartLine(),
                    'name' => $constant->name->toString(),
                ];
            }
        }

        return $found;
    }

    #[Override]
    public function message(): string
    {
        return 'Declare each class constant\'s type. Type the literal ones with php tools/refactor typed-constants --apply';
    }

    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ClassConstantTypeWriter();
    }

    // ----------[ Tests ]----------

    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('every class constant declares its type', ['tests/Fixtures/ClassConstants'], [[
                        'line' => 14,
                        'name' => 'UNTYPED',
                    ]]),
                    new FixtureCase('a constant without its type is found', [
                        'tests/Fixtures/ClassConstants/UntypedLimit.php',
                        'tests/Fixtures/ClassConstants',
                    ], [[
                        'line' => 14,
                        'name' => 'UNTYPED',
                    ]]),
                ];
            }

            /**
             * The how to fix.
             */
            private const string HOW_TO_FIX = 'Write each of these constants with its type, as const <type> NAME:';

            /**
             * The fixtures.
             */
            private const string FIXTURES = 'tests/Fixtures/ClassConstants';

            public function test_every_class_constant_declares_its_type(): void
            {
                $found = $this->untypedConstantsIn([
                    'app',
                    'domain',
                    'config',
                    'database',
                    'routes',
                    'tests/Architecture',
                ]);

                $this->assertNoResults($found, self::HOW_TO_FIX);
            }

            public function test_a_constant_without_its_type_is_found(): void
            {
                $this->assertSame(
                    ['tests/Fixtures/ClassConstants/UntypedLimit.php:14'],
                    self::locationsOf($this->untypedConstantsIn([self::FIXTURES])),
                );
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function untypedConstantsIn(array $folders): array
            {
                $found = [];

                foreach (CodeValidatorRegistry::findingsInFolders(
                    UntypedConstantScan::class,
                    array_map(base_path(...), $folders),
                ) as $path => $constants) {
                    $file = substr($path, strlen(base_path()) + 1);

                    foreach ($constants as $constant) {
                        $found[] = "{$file}:{$constant['line']} {$constant['name']}";
                    }
                }

                sort($found);

                return $found;
            }
        };
    }
}
