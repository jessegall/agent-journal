<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use Override;
use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Validators\CodeStyle\ConstructorThrowScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A value class checks its fields only with validation attributes, run where it is read; a Data, Dto or Resource whose
 * constructor throws is kept as path:line.
 *
 * @extends CodeValidator<string>
 */
final readonly class ConstructorValidationValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'constructor-validation:1';
    }

    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Validators/CodeStyle/ConstructorThrowScan.php'),
        ];
    }

    #[Override]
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

    #[Override]
    public function message(): string
    {
        return 'Check the field with a validation attribute on it, not in the constructor.';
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
                    new FixtureCase('a value class whose constructor throws is listed and others are not', [
                        'tests/Fixtures/ConstructorChecks/CheckedByMethod.php',
                        'tests/Fixtures/ConstructorChecks/CheckedInConstructor.php',
                        'tests/Fixtures/ConstructorChecks/CheckedThroughMethod.php',
                        'tests/Fixtures/ConstructorChecks',
                    ], [
                        'tests/Fixtures/ConstructorChecks/CheckedByMethod.php:12',
                        'tests/Fixtures/ConstructorChecks/CheckedInConstructor.php:12',
                        'tests/Fixtures/ConstructorChecks/CheckedThroughMethod.php:11',
                    ]),
                ];
            }

            public function test_a_value_class_whose_constructor_throws_is_listed_and_others_are_not(): void
            {
                $this->assertSame(
                    [
                        'tests/Fixtures/ConstructorChecks/CheckedByMethod.php:12',
                        'tests/Fixtures/ConstructorChecks/CheckedInConstructor.php:12',
                        'tests/Fixtures/ConstructorChecks/CheckedThroughMethod.php:11',
                    ],
                    self::locationsIn([base_path('tests/Fixtures/ConstructorChecks')]),
                );
            }

            public function test_no_value_of_the_project_validations_its_fields_in_its_constructor(): void
            {
                $found = self::locationsIn([app_path(), ...DomainFileReader::domainCode()]);

                $this->assertNoResults($found, CodeValidatorRegistry::messageOf(ConstructorValidationValidator::class));
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function locationsIn(array $folders): array
            {
                $found = [];

                foreach (CodeValidatorRegistry::findingsInFolders(ConstructorValidationValidator::class, $folders) as $locations) {
                    array_push($found, ...$locations);
                }

                sort($found);

                return $found;
            }
        };
    }
}
