<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ConstructorThrowScan;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * A value class checks its fields only with validation attributes, run where it is read; a Data, Dto or Resource whose
 * constructor throws is kept as path:line.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ConstructorValidationValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'constructor-validation:1';
    }

    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/ConstructorThrowScan.php')];
    }

    public function collect(ParsedFile $file): array
    {
        $throwing = new ConstructorThrowScan()->collect($file);
        $locations = [];

        foreach ($throwing as $finding) {
            [$class, $location] = explode('|', $finding, 2);

            if (ParsedFile::isExistingClass($class) && ParsedFile::extendsType($class, BaseData::class)) {
                $locations[] = $location;
            }
        }

        return $locations;
    }

    public function message(): string
    {
        return 'Check the field with a validation attribute on it, not in the constructor.';
    }

    // ----------[ Tests ]----------

    /**
     * A Data, Dto or Resource never checks its fields in its constructor: each check is a validation attribute, run where
     * the value is read.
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
                return [new FixtureCase('a value class whose constructor throws is listed and others are not', ['tests/Deprecated/Fixtures/ConstructorChecks/CheckedByMethod.php', 'tests/Deprecated/Fixtures/ConstructorChecks/CheckedInConstructor.php', 'tests/Deprecated/Fixtures/ConstructorChecks/CheckedThroughMethod.php', 'tests/Deprecated/Fixtures/ConstructorChecks'], ['tests/Deprecated/Fixtures/ConstructorChecks/CheckedByMethod.php:12', 'tests/Deprecated/Fixtures/ConstructorChecks/CheckedInConstructor.php:12', 'tests/Deprecated/Fixtures/ConstructorChecks/CheckedThroughMethod.php:11'])];
            }

            public function test_a_value_class_whose_constructor_throws_is_listed_and_others_are_not(): void
            {
                $this->assertSame(
                    [
                        'tests/Deprecated/Fixtures/ConstructorChecks/CheckedByMethod.php:12',
                        'tests/Deprecated/Fixtures/ConstructorChecks/CheckedInConstructor.php:12',
                        'tests/Deprecated/Fixtures/ConstructorChecks/CheckedThroughMethod.php:11',
                    ],
                    self::locationsIn([base_path('tests/Deprecated/Fixtures/ConstructorChecks')]),
                );
            }

            public function test_no_value_of_the_project_validations_its_fields_in_its_constructor(): void
            {
                $found = self::locationsIn([app_path(), ...DomainFileReader::domainCode()]);

                $this->assertNoResults($found, ArchitectureTester::messageOf(ConstructorValidationValidator::class));
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function locationsIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(ConstructorValidationValidator::class, $folders) as $locations) {
                    array_push($found, ...$locations);
                }

                sort($found);

                return $found;
            }
        };
    }
}
