<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\PageReadScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

final class PageQueriesTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It parses PHP sources in core and domains.')]
    public function test_page_reads_do_not_dispatch_on_headers_or_persist_refusal_codes(): void
    {
        $paths = [base_path('app'), ...DomainFileReader::domainCode()];

        $findings = array_filter(ArchitectureTester::findingsInFolders(PageReadScan::class, $paths));

        $this->assertNoResults(self::faultLines($findings));
    }

    public function test_session_refusals_and_loader_header_dispatch_are_found_at_their_call_sites(): void
    {
        $folder = base_path('tests/Fixtures/NativeDelivery/Refusal');

        $actual = ArchitectureTester::findingsInFolders(PageReadScan::class, [$folder]);
        $this->assertSame(
            [
                "{$folder}/NativeRefusal.php" => [],
                "{$folder}/PanelLoader.php" => [13],
                "{$folder}/RefusalShare.php" => [15, 20],
            ],
            $actual,
        );
    }
}
