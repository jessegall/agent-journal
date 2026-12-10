<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\OptionalInterfaceScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

#[TimeLimit(seconds: 20, reason: 'It scans PHP source in the app and its domains.')]
final class OptionalInterfacesTest extends TestCase
{
    public function test_defaults_for_the_checked_receiver_are_found(): void
    {
        $path = base_path('tests/Fixtures/OptionalInterfaces/Provider.php');

        $this->assertSame([12, 17, 26], ArchitectureTester::findings(OptionalInterfaceScan::class, [$path]));
    }

    public function test_callers_use_decorators_for_optional_interfaces(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $findings = [];

        foreach (ArchitectureTester::findingsInFolders(OptionalInterfaceScan::class, $folders) as $path => $lines) {
            foreach ($lines as $line) {
                $findings[] = "{$path}:{$line}";
            }
        }

        $this->assertNoResults($findings);
    }
}
