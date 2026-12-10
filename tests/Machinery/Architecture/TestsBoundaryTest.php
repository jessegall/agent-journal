<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\TestsBoundaryValidator;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Tests point the way the code does: a test of the tests folder names no domain, and a domain's test, kept in its own
 * tests folder, names only its own domain and the domains it requires. The architecture suite and its fixtures read
 * the whole project, so they stay out of the scan.
 */
final class TestsBoundaryTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/TestsBoundary';

    #[TimeLimit(seconds: 10, reason: 'It reads the test references of every installed domain from the one walk.')]
    public function test_no_test_points_into_a_domain_it_does_not_belong_to_or_require(): void
    {
        $faults = ArchitectureTester::findingsOf(TestsBoundaryValidator::class);

        $message = ArchitectureTester::messageOf(TestsBoundaryValidator::class);

        $this->assertNoResults($faults, $message."\n".implode("\n", $faults));
    }

    public function test_a_core_test_naming_a_domain_and_a_domain_test_naming_an_unrequired_one_are_found(): void
    {
        $root = base_path(self::FIXTURE);
        $requirements = ['TestOwner' => ['RequiredOwner'], 'RequiredOwner' => [], 'UnrequiredOwner' => []];
        $validator = new TestsBoundaryValidator($root, $requirements);
        $faults = $validator->validate(ArchitectureTester::findingsByFile($validator, [$root]));

        $locations = array_map(fn (string $fault) => strtok($fault, ' '), $faults);

        $this->assertSame([
            'domain/TestOwner/tests/Commands/CrossDomainRecordTest.php:10',
            'domain/TestOwner/tests/Commands/CrossDomainRecordTest.php:19',
            'tests/Commands/CoreRecordTest.php:17',
            'tests/Commands/CoreRecordTest.php:7',
        ], $locations);
    }
}
