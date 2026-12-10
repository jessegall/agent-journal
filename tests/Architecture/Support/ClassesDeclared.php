<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The classes a file declares, by full name; what they extend is asked of the running code afterwards, so a parent
 * changed in another file never leaves a stale finding.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ClassesDeclared extends ArchitectureValidator
{
    // ----------[ Rule ]----------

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

    // ----------[ Tests ]----------

    /**
     * No unit test takes the database: a test that needs rows is a command, state or entry test, so the unit tests stay
     * fast and run without one.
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
                return [new FixtureCase('every method of an interface or abstract class is described (2)', ['tests/Deprecated/Fixtures/ContractDescriptions/UndescribedContract.php'], []), new FixtureCase('a method without a description is found (2)', ['tests/Deprecated/Fixtures/ContractDescriptions/UndescribedContract.php'], []), new FixtureCase('a trait with a missing requirement is listed (1)', ['tests/Deprecated/Fixtures/TraitInterfaces'], ['Tests\Fixtures\TraitInterfaces\MarkedItem', 'Tests\Fixtures\TraitInterfaces\UnmarkedItem'])];
            }

            private const string HOW_TO_FIX = 'Move the test that needs the database out of the unit tests, or drop the rows:';

            public function test_no_unit_test_uses_the_hook_database(): void
            {
                $folders = [base_path('tests/Unit'), ...DomainFileReader::domainFolders('tests/Unit')];
                $stored = [];

                foreach (ArchitectureTester::findingsInFolders(ClassesDeclared::class, $folders) as $classes) {
                    foreach ($classes as $class) {
                        if (in_array(RefreshHookDatabase::class, class_uses_recursive($class), true)) {
                            $stored[] = $class;
                        }
                    }
                }

                $this->assertNoResults($stored, self::HOW_TO_FIX);
            }
        };
    }
}
