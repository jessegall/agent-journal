<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Symfony\Component\Finder\Finder;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\FrontendDeliveryScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

final class PageTransportTest extends TestCase
{
    #[TimeLimit(seconds: 20, reason: 'It parses Vue and TypeScript in core and domains.')]
    public function test_browser_page_requests_use_native_transport(): void
    {
        $domains = DomainFileReader::domainFolders('resources/js');
        $scripts = Finder::create()->files()->in([resource_path('js'), ...$domains])
            ->name(['*.js', '*.ts', '*.vue'])
            ->notName(['*.test.ts', '*.spec.ts', '*.d.ts', '*Testing.ts'])
            ->exclude(['generated', 'routes', 'actions', 'wayfinder', 'testing']);
        $paths = array_map(fn ($script) => $script->getPathname(), iterator_to_array($scripts, false));

        $this->assertNoResults(self::scan($paths));
    }

    public function test_raw_fetch_aliases_header_dispatch_and_replaced_reload_are_reported(): void
    {
        $folder = 'tests/Fixtures/NativeDelivery/Transport';
        $findings = self::scan([
            base_path($folder.'/Fetching.vue'),
            base_path($folder.'/Header.ts'),
            base_path($folder.'/Native.vue'),
        ]);

        $locations = array_map(fn (string $finding) => explode("\t", $finding, 2)[0], explode("\n", $findings));

        $this->assertSame(
            ["{$folder}/Fetching.vue:4", "{$folder}/Header.ts:3", "{$folder}/Header.ts:5"],
            $locations,
        );
    }

    /** @param list<string> $paths */
    private static function scan(array $paths): string
    {
        $findings = ArchitectureTester::findingsByFile(new FrontendDeliveryScan($paths), $paths);

        return str_replace(base_path().'/', '', self::faultLines($findings));
    }
}
