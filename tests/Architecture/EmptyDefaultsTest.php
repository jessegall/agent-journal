<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\EmptyDefaultScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;

final class EmptyDefaultsTest extends TestCase
{
    public function test_internal_values_do_not_acquire_empty_defaults(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];
        $findings = ScanCache::findings(new EmptyDefaultScan(), DomainFileReader::in($folders));

        $this->assertNoResults($findings, implode("\n", $findings));
    }

    public function test_the_scan_distinguishes_internal_values_from_request_and_json_input(): void
    {
        $fixture = dirname(__DIR__).'/Fixtures/Architecture/EmptyDefaults/ReadStep.php';
        $findings = ScanCache::findings(new EmptyDefaultScan(), [$fixture]);

        $this->assertSame(["{$fixture}:14", "{$fixture}:22", "{$fixture}:30", "{$fixture}:35"], self::locationsOf($findings));
    }
}
