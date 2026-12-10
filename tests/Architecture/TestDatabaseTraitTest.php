<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\TestDatabaseTraitValidator;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every test reaches its database through Tests\Support\RefreshHookDatabase, never through Laravel's database traits.
 */
#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class TestDatabaseTraitTest extends TestCase
{
    public function test_a_test_case_using_a_laravel_database_trait_is_named(): void
    {
        $facts = self::validatorFindings(TestDatabaseTraitValidator::class, ['tests/Fixtures/TestDatabaseTraits']);

        $this->assertSame(['tests/Fixtures/TestDatabaseTraits/RefreshingCase.php'], array_keys(array_filter($facts)));
    }

    public function test_no_test_uses_a_laravel_database_trait(): void
    {
        $this->assertNoResults(
            ArchitectureTester::findingsOf(TestDatabaseTraitValidator::class),
            ArchitectureTester::messageOf(TestDatabaseTraitValidator::class),
        );
    }
}
