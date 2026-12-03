<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\HandBuiltRequestScan;
use Tests\Architecture\Support\RepeatedRoutePrefixScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every HTTP request goes through Laravel's HTTP client, the Docker socket included: nothing opens a socket to write a
 * request it built as text, and no class writes the same route prefix twice, a method holding it as its base address.
 */
final class HandBuiltRequestsTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/HandBuiltRequests';

    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_request_of_the_project_is_built_by_hand(): void
    {
        $folders = [base_path('app'), ...glob(base_path('domain/*/src'), GLOB_ONLYDIR) ?: []];

        $this->assertNoResults($this->faultsIn($folders, new HandBuiltRequestScan()));
    }

    public function test_a_socket_and_a_written_request_line_are_listed_and_the_http_client_is_not(): void
    {
        $faults = $this->faultsIn([base_path(self::FIXTURE)], new HandBuiltRequestScan());
        preg_match_all('#HandBuiltRequests/(\w+)\.php:(\d+)\t#', implode("\n", $faults), $found, PREG_SET_ORDER);

        $this->assertSame(
            ['ExecStarter:18', 'ExecStarter:19'],
            array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found),
        );
    }

    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_class_writes_a_route_prefix_twice(): void
    {
        $folders = [base_path('app'), ...glob(base_path('domain/*/src'), GLOB_ONLYDIR) ?: []];

        $this->assertNoResults($this->faultsIn($folders, new RepeatedRoutePrefixScan()));
    }

    public function test_two_requests_on_one_prefix_are_listed_and_a_request_on_a_held_base_is_not(): void
    {
        $faults = $this->faultsIn([base_path(self::FIXTURE)], new RepeatedRoutePrefixScan());
        preg_match_all('#HandBuiltRequests/(\w+)\.php:(\d+)\t#', implode("\n", $faults), $found, PREG_SET_ORDER);

        $this->assertSame(
            ['ExecStarter:28', 'ExecStarter:33'],
            array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found),
        );
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders, HandBuiltRequestScan|RepeatedRoutePrefixScan $scan): array
    {
        $faults = [];

        foreach (ScanCache::findingsInFolders($scan, $folders) as $path => $results) {
            foreach ($results as $result) {
                $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
            }
        }

        return $faults;
    }
}
