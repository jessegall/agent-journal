<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\NullableOptionScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

final class NullableOptionTest extends TestCase
{
    public function test_null_conditionals_for_the_same_value_are_found(): void
    {
        $file = base_path('tests/Fixtures/NamedSteps/Options.php');

        $this->assertSame([13, 18, 27], ArchitectureTester::findings(NullableOptionScan::class, [$file]));
    }

    #[TimeLimit(seconds: 60, reason: 'Reads every production PHP file through the scan cache.')]
    public function test_nullable_values_use_the_option_factory(): void
    {
        $findings = ArchitectureTester::findingsInFolders(NullableOptionScan::class, [app_path(), ...DomainFileReader::domainCode()]);

        $this->assertNoResults(array_filter($findings), 'Use Option::fromValue, followed by filter or filterNot for any other condition.');
    }
}
