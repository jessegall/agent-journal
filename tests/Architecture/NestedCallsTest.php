<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\NestedCallScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * No row read is passed straight into another call or acted on in the same expression, and no null-safe call hangs on
 * another call's result: the inner result is bound first, or the read and its action are one named method.
 * tools/refactoring/nested-calls.php lists every such nesting through the same scan.
 */
final class NestedCallsTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/NestedCalls';

    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains when the scan cache is cold.')]
    public function test_no_call_nests_a_record_read_or_hangs_on_a_call(): void
    {
        $this->assertNoResults($this->faultsIn([base_path('app'), ...DomainFileReader::domainCode()]));
    }

    public function test_a_nested_read_a_chained_read_and_a_call_on_a_record_read_are_listed_and_bound_ones_and_subqueries_are_not(): void
    {
        preg_match_all('#NestedCalls/(\w+)\.php:(\d+)\t#', implode("\n", $this->faultsIn([base_path(self::FIXTURE)])), $found, PREG_SET_ORDER);

        $this->assertSame(
            ['PackageService:16', 'PackageService:21', 'PackageService:26', 'PackageService:31'],
            array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found),
        );
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(NestedCallScan::class, $folders) as $path => $results) {
            foreach ($results as $result) {
                $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
            }
        }

        return $faults;
    }
}
