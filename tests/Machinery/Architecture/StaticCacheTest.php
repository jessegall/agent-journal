<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\StaticCacheScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Nothing is cached in static memory, which a long-running Octane worker carries from one request and user to the
 * next: no static variable in a function and no static property written after its declaration.
 */
final class StaticCacheTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/StaticCache';

    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_nothing_of_the_project_keeps_state_in_static_memory(): void
    {
        $this->assertNoResults($this->faultsIn([base_path('app'), ...DomainFileReader::domainCode()]));
    }

    public function test_a_static_variable_and_each_static_property_write_are_listed_and_a_constant_is_not(): void
    {
        preg_match_all('#StaticCache/(\w+)\.php:(\d+)\t#', implode("\n", $this->faultsIn([base_path(self::FIXTURE)])), $found, PREG_SET_ORDER);

        $actual = array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found);
        $this->assertSame(
            ['ReportBookcase:23', 'ReportBookcase:25', 'ReportBookcase:27'],
            $actual,
        );
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(StaticCacheScan::class, $folders) as $path => $results) {
            foreach ($results as $result) {
                $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
            }
        }

        sort($faults);

        return $faults;
    }
}
