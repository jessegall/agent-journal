<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\HttpContainerAccessScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

final class HttpContainerAccessTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'Reads every Core and domain HTTP file.')]
    public function test_http_dependencies_are_injected(): void
    {
        $domains = DomainFileReader::domainFolders('src/Http');

        $this->assertNoResults(self::scan([app_path('Http'), ...$domains]));
    }

    public function test_direct_container_access_is_reported(): void
    {
        $fixture = 'tests/Fixtures/HttpContainerAccess/Http';
        $findings = explode("\n", self::scan([base_path($fixture)]));

        $expected = array_map(fn (int $line) => "{$fixture}/NotePage.php:{$line}", range(16, 19));
        $actual = array_map(fn (string $finding) => explode("\t", $finding, 2)[0], $findings);
        $this->assertSame(
            $expected,
            $actual,
        );
    }

    /** @param list<string> $folders */
    private static function scan(array $folders): string
    {
        $findings = ArchitectureTester::findingsInFolders(HttpContainerAccessScan::class, $folders);

        return str_replace(base_path().'/', '', self::faultLines($findings));
    }
}
