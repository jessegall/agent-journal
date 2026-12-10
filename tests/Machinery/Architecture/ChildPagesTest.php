<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ChildPageScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Every tab, section, view and panel of a page is a child page of its own, with its own class, route and props, that
 * extends the page it fills: no route picks what it shows from a value, and nothing reads a chosen tab. The record a
 * page is about comes from a <Resource>PageTargetResolver, never a resolver named for what it shows.
 */
final class ChildPagesTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app, the routes and the domains.')]
    public function test_no_page_picks_its_tab_section_view_or_panel_from_a_value(): void
    {
        $folders = [
            base_path('app'),
            base_path('routes'),
            ...DomainFileReader::domainCode(),
            ...DomainFileReader::domainFolders('routes'),
        ];

        $this->assertNoResults($this->faultsIn($folders), 'Make each a child page (app/Http/Pages/ChildPages): ');
    }

    public function test_a_selected_value_a_tab_read_a_misnamed_resolver_and_an_enum_on_a_child_page_are_listed_and_the_right_ones_not(): void
    {
        $faults = $this->faultsIn([base_path('tests/Fixtures/ChildPages')]);
        $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);
        sort($locations);

        $this->assertSame([
            'tests/Fixtures/ChildPages/Http/View/RecordPageRead.php:7',
            'tests/Fixtures/ChildPages/PageResolvers.php:7',
            'tests/Fixtures/ChildPages/PanelPages.php:9',
            'tests/Fixtures/ChildPages/RecordRequest.php:13',
            'tests/Fixtures/ChildPages/RecordRequest.php:9',
            'tests/Fixtures/ChildPages/TargetRequests.php:7',
            'tests/Fixtures/ChildPages/routes.php:8',
            'tests/Fixtures/ChildPages/routes.php:9',
        ], $locations);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(ChildPageScan::class, $folders) as $path => $results) {
            foreach ($results as $result) {
                $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
            }
        }

        return $faults;
    }
}
