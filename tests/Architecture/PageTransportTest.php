<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Symfony\Component\Finder\Finder;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\FrontendDeliveryScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

#[TimeLimit(seconds: 8, reason: 'Each test starts the TypeScript scanner in Node, which takes seconds under load.')]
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

    public function test_a_replaced_router_function_is_reported_and_native_visit_options_pass(): void
    {
        $found = self::findingsOf(['Replacing.ts', 'NativeVisit.ts']);

        $this->assertSame([3, 4], $found['Replacing.ts']);
        $this->assertSame([], $found['NativeVisit.ts']);
    }

    public function test_a_hand_grown_page_array_and_page_arithmetic_are_reported_and_a_derived_list_passes(): void
    {
        $found = self::findingsOf(['Growing.vue', 'Paged.vue']);

        $this->assertSame([8, 9, 10, 11], $found['Growing.vue']);
        $this->assertSame([], $found['Paged.vue']);
    }

    public function test_a_shared_busy_flag_and_a_made_key_are_reported_and_a_keyed_form_passes(): void
    {
        $found = self::findingsOf(['Sending.vue', 'KeyedForm.vue']);

        $this->assertSame([4, 11], $found['Sending.vue']);
        $this->assertSame([], $found['KeyedForm.vue']);
    }

    public function test_a_module_store_of_drafts_is_reported_and_a_remembered_draft_passes(): void
    {
        $found = self::findingsOf(['Draft.ts', 'RememberedDraft.ts']);

        $this->assertSame([1], $found['Draft.ts']);
        $this->assertSame([], $found['RememberedDraft.ts']);
    }

    /**
     * The lines found in each fixture of tests/Fixtures/NativeDelivery, by file name; a fixture that was not
     * scanned has no entry, so it never reads as a passing file.
     *
     * @param  list<string>  $names
     * @return array<string, list<int>>
     */
    private static function findingsOf(array $names): array
    {
        $paths = array_map(fn (string $name) => base_path('tests/Fixtures/NativeDelivery/'.$name), $names);
        $found = [];

        foreach (ArchitectureTester::findingsByFile(new FrontendDeliveryScan($paths), $paths) as $path => $faults) {
            $found[basename($path)] = array_map(fn (string $fault) => (int) explode("\t", $fault, 2)[0], $faults);
        }

        sort($names);
        ksort($found);
        self::assertSame($names, array_keys($found));

        return $found;
    }

    /** @param list<string> $paths */
    private static function scan(array $paths): string
    {
        $findings = ArchitectureTester::findingsByFile(new FrontendDeliveryScan($paths), $paths);

        return str_replace(base_path().'/', '', self::faultLines($findings));
    }
}
