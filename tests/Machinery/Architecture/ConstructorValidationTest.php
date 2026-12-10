<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\ConstructorValidationValidator;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A Data, Dto or Resource never checks its fields in its constructor: each check is a validation attribute, run where
 * the value is read.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the project.')]
final class ConstructorValidationTest extends TestCase
{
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
}
