<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Symfony\Component\Finder\Finder;
use Tests\Architecture\Support\FrontendDeliveryScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

final class PageTransportTest extends TestCase
{
    #[TimeLimit(seconds: 20, reason: 'It parses Vue and TypeScript in core and domains.')]
    public function test_browser_page_requests_use_native_transport(): void
    {
        $domains = glob(base_path('domain/*/resources/js'), GLOB_ONLYDIR) ?: [];
        $scripts = Finder::create()->files()->in([resource_path('js'), ...$domains])
            ->name(['*.js', '*.ts', '*.vue'])
            ->notName(['*.test.ts', '*.spec.ts', '*.d.ts', '*Testing.ts'])
            ->exclude(['generated', 'routes', 'actions', 'wayfinder', 'testing']);
        $paths = array_map(fn ($script) => $script->getPathname(), iterator_to_array($scripts, false));

        $this->assertNoResults(self::scan($paths));
    }

    public function test_raw_fetch_aliases_header_dispatch_and_replaced_reload_are_reported(): void
    {
        $directory = 'tests/Fixtures/NativeDelivery/Transport';
        $findings = self::scan([
            base_path($directory.'/Fetching.vue'),
            base_path($directory.'/Header.ts'),
            base_path($directory.'/Native.vue'),
        ]);

        $locations = array_map(fn (string $finding) => explode("\t", $finding, 2)[0], explode("\n", $findings));

        $this->assertSame(
            ["{$directory}/Fetching.vue:4", "{$directory}/Header.ts:3", "{$directory}/Header.ts:5"],
            $locations,
        );
    }

    /** @param list<string> $paths */
    private static function scan(array $paths): string
    {
        $findings = ScanCache::findingsByFile(new FrontendDeliveryScan($paths), $paths);

        return str_replace(base_path().'/', '', self::faultLines($findings));
    }
}
