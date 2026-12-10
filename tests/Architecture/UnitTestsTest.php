<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\UnitTestDatabaseTraitValidator;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A unit test runs without the database: no class of tests/Unit or of a domain's tests/Unit uses RefreshHookDatabase
 * or CommitsHookRows, and a fixture that does is listed by name.
 */
#[TimeLimit(seconds: 15, reason: 'It reads the parsed unit test files.')]
final class UnitTestsTest extends TestCase
{
    public function test_no_unit_test_uses_a_database_trait(): void
    {
        $this->assertNoResults(ArchitectureTester::findingsOf(UnitTestDatabaseTraitValidator::class));
    }

    public function test_a_unit_test_with_a_database_trait_is_listed(): void
    {
        $found = self::validatorFindings(
            UnitTestDatabaseTraitValidator::class,
            ['tests/Fixtures/UnitTests/tests/Unit'],
        );

        $this->assertSame(
            [
                'tests/Fixtures/UnitTests/tests/Unit/DatabaseUnitTest.php',
            ],
            self::locationsOf(array_merge([], ...array_values($found))),
        );
    }
}
