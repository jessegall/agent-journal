<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\SwallowedFailureScan;
use Tests\Support\ScanCache\DomainFileReader;

final class SwallowedFailuresTest extends TestCase
{
    public function test_catches_keep_failures_visible(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];
        $findings = ArchitectureTester::findings(SwallowedFailureScan::class, DomainFileReader::in($folders));

        $this->assertNoResults($findings, implode("\n", $findings));
    }

    public function test_empty_catches_skips_and_defaults_are_distinct_from_invalid_input(): void
    {
        $fixture = dirname(__DIR__).'/Fixtures/Architecture/SwallowedFailures/ReadRecord.php';
        $findings = ArchitectureTester::findings(SwallowedFailureScan::class, [$fixture]);

        $this->assertSame(["{$fixture}:16", "{$fixture}:24", "{$fixture}:34"], self::locationsOf($findings));
    }
}
