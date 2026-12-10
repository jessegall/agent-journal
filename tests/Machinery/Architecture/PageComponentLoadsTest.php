<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\PageComponentLoadScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A component a page names draws what its page sent and never reads its own data through a loader: every page embeds
 * the data its components need, from its own resolvers.
 */
final class PageComponentLoadsTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_component_a_page_names_reads_through_a_loader(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];

        $this->assertNoResults($this->faultsIn($folders), 'Send it from the page: ');
    }

    public function test_a_named_component_that_loads_is_listed_and_one_that_draws_its_props_is_not(): void
    {
        $faults = $this->faultsIn([base_path('tests/Fixtures/PageComponentLoads')]);
        $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

        $this->assertSame(['tests/Fixtures/PageComponentLoads/Http/Pages/NotePage.php:11'], $locations);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(PageComponentLoadScan::class, $folders) as $path => $results) {
            foreach ($results as $result) {
                $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
            }
        }

        return $faults;
    }
}
