<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\ClassConst;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The class constants of a file declared without a type, each with its line and name.
 *
 * @extends ArchitectureValidator<array{line: int, name: string}>
 */
final readonly class UntypedConstantScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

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

    // ----------[ Tests ]----------

    /**
     * Every class constant declares its type: `public const string NAME = 'x';`, never `const NAME`.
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
                return [new FixtureCase('every class constant declares its type', ['tests/Deprecated/Fixtures/ClassConstants'], [['line' => 14, 'name' => 'UNTYPED']]), new FixtureCase('a constant without its type is found', ['tests/Deprecated/Fixtures/ClassConstants/UntypedLimit.php', 'tests/Deprecated/Fixtures/ClassConstants'], [['line' => 14, 'name' => 'UNTYPED']])];
            }

            private const string HOW_TO_FIX = 'Write each of these constants with its type, as const <type> NAME:';

            private const string FIXTURES = 'tests/Deprecated/Fixtures/ClassConstants';

            public function test_every_class_constant_declares_its_type(): void
            {
                $found = $this->untypedConstantsIn(['app', 'domain', 'config', 'database', 'routes', 'tests/Architecture', 'tests/Fixtures']);
                $outsideFixtures = array_filter($found, fn (string $result) => ! str_starts_with($result, self::FIXTURES.'/'));

                $this->assertNoResults(array_values($outsideFixtures), self::HOW_TO_FIX);
            }

            public function test_a_constant_without_its_type_is_found(): void
            {
                $this->assertSame(
                    ['tests/Deprecated/Fixtures/ClassConstants/UntypedLimit.php:14'],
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

                foreach (ArchitectureTester::findingsInFolders(UntypedConstantScan::class, array_map(base_path(...), $folders)) as $path => $constants) {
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
