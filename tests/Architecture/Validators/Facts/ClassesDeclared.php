<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Facts;

use Override;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The classes a file declares, by full name; what they extend is asked of the running code afterwards, so a parent
 * changed in another file never leaves a stale finding.
 *
 * @extends CodeValidator<string>
 */
final readonly class ClassesDeclared extends CodeValidator
{

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'classes-declared-1';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        return array_values(array_filter(array_map(
            fn (Class_ $class) => $class->namespacedName?->toString() ?? '',
            NodeIndex::findInstanceOf($file->statements, Class_::class),
        ), fn (string $name) => $name !== ''));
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
                    new FixtureCase('every method of an interface or abstract class is described (2)', ['tests/Fixtures/ContractDescriptions/UndescribedContract.php'], []),
                    new FixtureCase('a method without a description is found (2)', ['tests/Fixtures/ContractDescriptions/UndescribedContract.php'], []),
                    new FixtureCase('a trait with a missing requirement is listed (1)', ['tests/Fixtures/TraitInterfaces'], [
                        'Tests\Fixtures\TraitInterfaces\MarkedItem',
                        'Tests\Fixtures\TraitInterfaces\UnmarkedItem',
                    ]),
                ];
            }

            /**
             * The how to fix.
             */
            private const string HOW_TO_FIX = 'Move the test that needs the database out of the unit tests, or drop the rows:';

            public function test_no_unit_test_uses_the_hook_database(): void
            {
                $folders = [
                    base_path('tests/Unit'),
                    ...DomainFileReader::domainFolders('tests/Unit'),
                ];

                $stored = [];

                foreach (CodeValidatorRegistry::findingsInFolders(ClassesDeclared::class, $folders) as $classes) {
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
