<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\FrontendDeliveryValidator;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

final class PageTransportTest extends TestCase
{
    #[TimeLimit(seconds: 20, reason: 'It reads Vue and TypeScript in core and domains.')]
    public function test_browser_page_requests_use_native_transport(): void
    {
        $this->assertNoResults(ArchitectureTester::findingsOf(FrontendDeliveryValidator::class));
    }

    public function test_raw_fetch_aliases_header_dispatch_and_replaced_reload_are_reported(): void
    {
        $folder = 'tests/Fixtures/NativeDelivery/Transport';
        $facts = ArchitectureTester::findingsByFile(FrontendDeliveryValidator::class, [base_path($folder)]);
        ksort($facts);
        $findings = str_replace(base_path().'/', '', self::faultLines($facts));

        $locations = array_map(fn (string $finding) => explode("\t", $finding, 2)[0], explode("\n", $findings));

        $this->assertSame(
            ["{$folder}/Fetching.vue:4", "{$folder}/Header.ts:3", "{$folder}/Header.ts:5"],
            $locations,
        );
    }
}
