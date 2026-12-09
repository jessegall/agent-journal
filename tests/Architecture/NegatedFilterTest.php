<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\NegatedFilterScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

final class NegatedFilterTest extends TestCase
{
    public function test_a_filter_with_a_negated_predicate_is_found(): void
    {
        $file = base_path('tests/Fixtures/NamedSteps/Filters.php');

        $this->assertSame([10, 11], ArchitectureTester::findings(NegatedFilterScan::class, [$file]));
    }

    #[TimeLimit(seconds: 60, reason: 'Reads every production PHP file through the scan cache.')]
    public function test_filters_use_the_named_negated_operation(): void
    {
        $findings = ArchitectureTester::findingsInFolders(NegatedFilterScan::class, [app_path(), ...DomainFileReader::domainCode()]);

        $this->assertNoResults(array_filter($findings), 'Use filterNot on an Option or reject on a collection.');
    }
}
