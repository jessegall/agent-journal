<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ThrowOnlyGuardScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A method whose only purpose is to throw when something does not hold is named assert<What>, never
 * require, ensure, check, guard or refuse.
 */
#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class ThrowOnlyGuardTest extends TestCase
{
    public function test_a_throw_only_require_is_found_and_an_assert_and_an_replying_validation_pass(): void
    {
        $this->assertSame(
            ['Tests\\Fixtures\\ThrowOnlyGuards\\Gate::requireStarted', 'Tests\\Fixtures\\ThrowOnlyGuards\\Gate::requireStartedNow'],
            $this->guardsIn([base_path('tests/Fixtures/ThrowOnlyGuards')]),
        );
    }

    public function test_no_throw_only_method_of_the_core_or_the_domains_is_named_as_a_guard(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode(), base_path('tests/Support')];

        $this->assertNoResults($this->guardsIn($folders));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function guardsIn(array $folders): array
    {
        $found = ArchitectureTester::findings(ThrowOnlyGuardScan::class, DomainFileReader::in($folders));
        sort($found);

        return $found;
    }
}
