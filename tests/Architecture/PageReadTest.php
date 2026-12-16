<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Support\PagerMetadataScan;
use Tests\Architecture\Validators\Pages\PageReadScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Page reads go through Inertia: no loader header dispatch, no refusal code kept by hand, no read at once where a
 * selected callback fits, and no paginator metadata rebuilt outside ListPagePagerData.
 */
final class PageReadTest extends TestCase
{
    /**
     * The fixtures.
     */
    private const string FIXTURES = 'tests/Fixtures/NativeDelivery';

    #[TimeLimit(seconds: 15, reason: 'It parses PHP sources in core and domains.')]
    public function test_page_reads_do_not_dispatch_on_headers_persist_refusal_codes_or_read_at_once(): void
    {
        $findings = array_filter(CodeValidatorRegistry::findingsInFolders(PageReadScan::class, self::productionPaths()));

        $this->assertNoResults(self::faultLines($findings));
    }

    #[TimeLimit(seconds: 30, reason: 'It parses PHP sources in core and domains and follows each pager call.')]
    public function test_paginator_metadata_is_not_rebuilt_by_hand_outside_the_pager_data(): void
    {
        $findings = array_filter(
            CodeValidatorRegistry::findingsInFolders(new PagerMetadataScan(), self::productionPaths()),
        );

        $this->assertNoResults(self::faultLines($findings));
    }

    public function test_session_refusals_aliases_and_loader_header_dispatch_are_found_at_their_call_sites(): void
    {
        $folder = base_path(self::FIXTURES.'/Refusal');

        $this->assertSame(
            [
                "{$folder}/NativeRefusal.php" => [],
                "{$folder}/PanelLoader.php" => [
                    13,
                ],
                "{$folder}/RefusalShare.php" => [
                    16,
                    21,
                    27,
                    34,
                ],
            ],
            CodeValidatorRegistry::findingsInFolders(PageReadScan::class, [$folder]),
        );
    }

    public function test_reads_before_optional_deferred_or_once_selection_are_found_and_selected_reads_pass(): void
    {
        $eager = base_path(self::FIXTURES.'/EagerShare.php');
        $selected = base_path(self::FIXTURES.'/SelectedShare.php');
        $found = CodeValidatorRegistry::findingsByFile(PageReadScan::class, [$eager, $selected]);

        $this->assertArrayHasKey($eager, $found);
        $this->assertSame([20, 28, 29], $found[$eager]);
        $this->assertArrayHasKey($selected, $found);
        $this->assertSame([], $found[$selected]);
    }

    public function test_hand_built_paginator_metadata_is_found_and_the_native_pager_passes(): void
    {
        $paging = base_path(self::FIXTURES.'/Paging.php');
        $native = base_path(self::FIXTURES.'/NativePager.php');
        $found = CodeValidatorRegistry::findingsByFile(new PagerMetadataScan(), [$paging, $native]);

        $this->assertArrayHasKey($paging, $found);
        $this->assertSame([17, 20, 21], $found[$paging]);
        $this->assertArrayHasKey($native, $found);
        $this->assertSame([], $found[$native]);
    }

    /**
     * @return list<string>
     */
    private static function productionPaths(): array
    {
        return [
            base_path('app'),
            ...DomainFileReader::domainCode(),
        ];
    }
}
