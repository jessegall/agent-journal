<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\PageReadScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

final class PageReadsTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It parses PHP sources in core and domains.')]
    public function test_page_reads_do_not_dispatch_on_headers_or_persist_refusal_codes(): void
    {
        $paths = [base_path('app'), ...glob(base_path('domain/*/src'), GLOB_ONLYDIR) ?: []];

        $findings = array_filter(ScanCache::findingsInFolders(new PageReadScan(), $paths));

        $this->assertNoResults(self::faultLines($findings));
    }

    public function test_session_refusals_and_loader_header_dispatch_are_found_at_their_call_sites(): void
    {
        $directory = base_path('tests/Fixtures/NativeDelivery/Refusal');

        $this->assertSame(
            [
                "{$directory}/NativeRefusal.php" => [],
                "{$directory}/PanelLoader.php" => [13],
                "{$directory}/RefusalShare.php" => [15, 20],
            ],
            ScanCache::findingsInFolders(new PageReadScan(), [$directory]),
        );
    }
}
