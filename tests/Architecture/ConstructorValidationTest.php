<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\ConstructorValidationScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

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
            ConstructorValidationScan::in([base_path('tests/Fixtures/ConstructorChecks')]),
        );
    }

    public function test_no_value_of_the_project_validations_its_fields_in_its_constructor(): void
    {
        $this->assertNoResults(ConstructorValidationScan::in([app_path(), ...DomainFileReader::domainCode()]));
    }
}
