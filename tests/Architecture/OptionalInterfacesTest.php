<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\OptionalInterfaceScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

#[TimeLimit(seconds: 20, reason: 'It scans PHP source in the app and its domains.')]
final class OptionalInterfacesTest extends TestCase
{
    public function test_defaults_for_the_checked_receiver_are_found(): void
    {
        $path = base_path('tests/Fixtures/OptionalInterfaces/Provider.php');

        $this->assertSame([12, 17, 26], ScanCache::findings(new OptionalInterfaceScan(), [$path]));
    }

    public function test_callers_use_decorators_for_optional_interfaces(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $findings = [];

        foreach (ScanCache::findingsInFolders(new OptionalInterfaceScan(), $folders) as $path => $lines) {
            foreach ($lines as $line) {
                $findings[] = "{$path}:{$line}";
            }
        }

        $this->assertNoResults($findings);
    }
}
